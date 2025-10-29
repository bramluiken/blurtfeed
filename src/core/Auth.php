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

        // Set cookie for 10 years
        $expire = time() + (365 * 10 * 24 * 60 * 60);
        setcookie('device_token', $token, [
            'expires' => $expire,
            'path' => '/',
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']),
            'samesite' => 'Lax'
        ]);

        return $token;
    }

    public static function createAnonymousDeviceToken(): string {
        $token = bin2hex(random_bytes(32));
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // Create device token WITHOUT user_id (anonymous)
        Database::query(
            'INSERT INTO device_tokens (token, user_agent) VALUES (?, ?)',
            [$token, $userAgent]
        );

        // Set cookie for 10 years
        $expire = time() + (365 * 10 * 24 * 60 * 60);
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

    public static function sendMagicLink(string $email): bool {
        $user = Database::fetchOne('SELECT * FROM users WHERE email = ?', [$email]);

        if (!$user) {
            return false;
        }

        $token = bin2hex(random_bytes(32));

        // Store in database with 15 minute expiration
        Database::query(
            'INSERT INTO magic_links (token, user_id, expires_at) VALUES (?, ?, NOW() + INTERVAL \'15 minutes\')',
            [$token, $user['id']]
        );

        $link = self::getBaseUrl() . '?magic=' . $token;
        self::sendEmail($email, 'Login to BlurtFeed', "Click here to log in: $link");

        return true;
    }

    public static function verifyMagicLink(string $token): bool {
        // Fetch and delete the magic link token in one query
        $magicLink = Database::fetchOne(
            'DELETE FROM magic_links WHERE token = ? AND expires_at > NOW() RETURNING user_id',
            [$token]
        );

        if (!$magicLink) {
            return false;
        }

        self::createDeviceToken($magicLink['user_id']);
        self::$currentUser = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$magicLink['user_id']]);

        return true;
    }

    public static function cleanupExpiredMagicLinks(): void {
        // Clean up expired magic links (can be called periodically)
        Database::query('DELETE FROM magic_links WHERE expires_at < NOW()');
    }

    public static function getCsrfToken(): string {
        return self::$csrfToken;
    }

    private static function generateCsrfToken(string $deviceToken): string {
        // Generate CSRF token from device token using HMAC
        // This ensures the token is deterministic (same device = same CSRF token)
        // but unpredictable without knowing the secret
        $secret = self::getCsrfSecret();
        return hash_hmac('sha256', $deviceToken, $secret);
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
        return hash_equals(self::$csrfToken, $token);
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
}
