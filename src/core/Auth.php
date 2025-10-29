<?php

namespace BlurtFeed\Core;

class Auth {
    private static ?array $currentUser = null;
    private static ?string $csrfToken = null;

    public static function init(): void {
        // Check for device token
        if (isset($_COOKIE['device_token'])) {
            self::authenticateByDeviceToken($_COOKIE['device_token']);
        }

        // Generate CSRF token from device token (or create temporary one for guests)
        $deviceToken = $_COOKIE['device_token'] ?? '';
        self::$csrfToken = self::generateCsrfToken($deviceToken);
    }

    private static function authenticateByDeviceToken(string $token): void {
        $result = Database::fetchOne(
            'SELECT u.*, dt.last_used_at as token_last_used FROM users u
             JOIN device_tokens dt ON dt.user_id = u.id
             WHERE dt.token = ?',
            [$token]
        );

        if ($result) {
            self::$currentUser = $result;

            // Only update timestamps if last update was > 60 seconds ago (throttle to reduce DB writes)
            $lastUsed = $result['token_last_used'] ? strtotime($result['token_last_used']) : 0;
            $now = time();

            if ($now - $lastUsed > 60) {
                // Update last used timestamp (non-blocking, fire and forget)
                Database::query(
                    'UPDATE device_tokens SET last_used_at = NOW() WHERE token = ?',
                    [$token]
                );

                // Update user last seen (non-blocking)
                Database::query(
                    'UPDATE users SET last_seen_at = NOW() WHERE id = ?',
                    [$result['id']]
                );
            }
        }
    }

    public static function user(): ?array {
        return self::$currentUser;
    }

    public static function isAuthenticated(): bool {
        return self::$currentUser !== null;
    }

    public static function isAdmin(): bool {
        return self::$currentUser && self::$currentUser['is_admin'];
    }

    public static function isVerified(): bool {
        return self::$currentUser && self::$currentUser['is_verified'];
    }

    public static function userId(): ?int {
        return self::$currentUser ? (int) self::$currentUser['id'] : null;
    }

    public static function createDeviceToken(int $userId): string {
        $token = bin2hex(random_bytes(32));
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        Database::query(
            'INSERT INTO device_tokens (token, user_id, user_agent) VALUES (?, ?, ?)',
            [$token, $userId, $userAgent]
        );

        // Set cookie for 1 year
        $expire = time() + (365 * 24 * 60 * 60);
        setcookie('device_token', $token, [
            'expires' => $expire,
            'path' => '/',
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']),
            'samesite' => 'Lax'
        ]);

        return $token;
    }

    public static function createVerificationToken(): string {
        return bin2hex(random_bytes(32));
    }

    public static function verifyEmail(string $token): bool {
        $user = Database::fetchOne(
            'SELECT id FROM users WHERE verification_token = ?',
            [$token]
        );

        if (!$user) {
            return false;
        }

        Database::update(
            'users',
            ['is_verified' => 't', 'verification_token' => null],
            'id = :id',
            ['id' => $user['id']]
        );

        // Create device token and log in
        self::createDeviceToken($user['id']);
        self::$currentUser = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$user['id']]);

        return true;
    }

    // Unified email authentication (replaces both verification and magic links)
    public static function sendEmailAuth(string $email): bool {
        $user = Database::fetchOne('SELECT * FROM users WHERE email = ?', [$email]);

        if (!$user) {
            return false;
        }

        $token = bin2hex(random_bytes(32));

        // Store in database with 24 hour expiration
        Database::query(
            'INSERT INTO email_auth_tokens (token, user_id, expires_at) VALUES (?, ?, NOW() + INTERVAL \'24 hours\')',
            [$token, $user['id']]
        );

        $link = self::getBaseUrl() . '?auth=' . $token;
        $subject = $user['is_verified'] ? 'Login to BlurtFeed' : 'Verify your email';
        $message = "Click here to log in (link expires in 24 hours): $link";

        self::sendEmail($email, $subject, $message);

        return true;
    }

    public static function verifyEmailAuth(string $token): bool {
        // Fetch and delete the auth token in one query (one-time use)
        $authToken = Database::fetchOne(
            'DELETE FROM email_auth_tokens WHERE token = ? AND expires_at > NOW() RETURNING user_id',
            [$token]
        );

        if (!$authToken) {
            return false;
        }

        $userId = $authToken['user_id'];

        // Mark user as verified if not already
        Database::query(
            'UPDATE users SET is_verified = true, verification_token = NULL WHERE id = ? AND is_verified = false',
            [$userId]
        );

        // Create device token for this device
        self::createDeviceToken($userId);
        self::$currentUser = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$userId]);

        // Publish any pending posts for this user
        self::publishPendingPosts($userId);

        return true;
    }

    private static function publishPendingPosts(int $userId): void {
        // Publish pending blurts
        Database::query(
            'UPDATE blurts SET pending = FALSE WHERE user_id = ? AND pending = TRUE',
            [$userId]
        );

        // Publish pending replies
        Database::query(
            'UPDATE replies SET pending = FALSE WHERE user_id = ? AND pending = TRUE',
            [$userId]
        );
    }

    public static function cleanupExpiredAuthTokens(): void {
        // Clean up expired auth tokens (called periodically)
        Database::query('DELETE FROM email_auth_tokens WHERE expires_at < NOW()');
    }

    public static function getCsrfToken(): string {
        return self::$csrfToken;
    }

    private static function generateCsrfToken(string $deviceToken): string {
        // Generate CSRF token from device token using HMAC with 1-hour rotation
        // Token includes timestamp (hourly window) for automatic rotation
        $secret = self::getCsrfSecret();
        $timestamp = floor(time() / 3600); // 1-hour windows
        return hash_hmac('sha256', $deviceToken . $timestamp, $secret);
    }

    private static function getCsrfSecret(): string {
        // Load secret from config, or generate one if not exists
        $configPath = __DIR__ . '/../../config.php';
        if (file_exists($configPath)) {
            $config = require $configPath;
            if (isset($config['csrf_secret'])) {
                return $config['csrf_secret'];
            }
        }

        // Fallback: generate a secret from server-specific values
        // This is deterministic per server but changes if config changes
        $serverSalt = $_SERVER['SERVER_NAME'] ?? 'localhost';
        return hash('sha256', $serverSalt . __FILE__);
    }

    public static function validateCsrf(string $token): bool {
        // Accept current hour token
        if (hash_equals(self::$csrfToken, $token)) {
            return true;
        }

        // Also accept previous hour token (during transition period)
        $deviceToken = $_COOKIE['device_token'] ?? '';
        $secret = self::getCsrfSecret();
        $previousTimestamp = floor(time() / 3600) - 1;
        $previousToken = hash_hmac('sha256', $deviceToken . $previousTimestamp, $secret);

        return hash_equals($previousToken, $token);
    }

    public static function sendEmail(string $to, string $subject, string $message): bool {
        // Load config
        if (!file_exists(__DIR__ . '/../../config.php')) {
            return false;
        }

        $config = require __DIR__ . '/../../config.php';

        $headers = [
            'From: ' . ($config['email_from'] ?? 'noreply@blurtfeed.local'),
            'Content-Type: text/plain; charset=UTF-8'
        ];

        return mail($to, $subject, $message, implode("\r\n", $headers));
    }

    public static function getBaseUrl(): string {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }

    public static function logout(): void {
        if (isset($_COOKIE['device_token'])) {
            Database::delete('device_tokens', 'token = ?', [$_COOKIE['device_token']]);
            setcookie('device_token', '', time() - 3600, '/');
        }

        self::$currentUser = null;
    }

    // IP-based rate limiting for registration/authentication
    public static function checkIpRateLimit(string $action, int $maxAttempts, int $windowSeconds): bool {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = $action . '_ip_' . $ip;

        $limit = Database::fetchOne(
            'SELECT * FROM rate_limits WHERE key = ?',
            [$key]
        );

        if (!$limit) {
            // First attempt - create record
            Database::insert('rate_limits', [
                'key' => $key,
                'count' => 1,
                'reset_at' => date('Y-m-d H:i:s', time() + $windowSeconds)
            ]);
            return true;
        }

        // Check if window has expired
        if (strtotime($limit['reset_at']) < time()) {
            // Reset the counter
            Database::update('rate_limits', [
                'count' => 1,
                'reset_at' => date('Y-m-d H:i:s', time() + $windowSeconds)
            ], 'key = :key', ['key' => $key]);
            return true;
        }

        // Check if limit exceeded
        if ($limit['count'] >= $maxAttempts) {
            return false;
        }

        // Increment counter
        Database::query(
            'UPDATE rate_limits SET count = count + 1 WHERE key = ?',
            [$key]
        );
        return true;
    }

    // Automatic cleanup functions (call periodically)
    public static function runPeriodicCleanup(): void {
        // Run cleanup on 1% of requests (probabilistic)
        if (rand(1, 100) !== 1) {
            return;
        }

        // Cleanup expired email auth tokens
        Database::query('DELETE FROM email_auth_tokens WHERE expires_at < NOW()');

        // Cleanup old rate limits (older than 1 day)
        Database::query('DELETE FROM rate_limits WHERE reset_at < NOW() - INTERVAL \'1 day\'');

        // Cleanup very old device tokens (unused for 2 years)
        Database::query('DELETE FROM device_tokens WHERE last_used_at < NOW() - INTERVAL \'2 years\'');
    }
}

