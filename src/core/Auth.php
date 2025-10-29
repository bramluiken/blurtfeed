<?php

namespace BlurtFeed\Core;

class Auth {
    private static ?array $currentUser = null;
    private static ?string $csrfToken = null;

    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Initialize CSRF token
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        self::$csrfToken = $_SESSION['csrf_token'];

        // Check for device token
        if (isset($_COOKIE['device_token'])) {
            self::authenticateByDeviceToken($_COOKIE['device_token']);
        }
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
        $_SESSION['magic_token_' . $token] = [
            'user_id' => $user['id'],
            'expires' => time() + 900 // 15 minutes
        ];

        $link = self::getBaseUrl() . '?magic=' . $token;
        self::sendEmail($email, 'Login to BlurtFeed', "Click here to log in: $link");

        return true;
    }

    public static function verifyMagicLink(string $token): bool {
        $key = 'magic_token_' . $token;

        if (!isset($_SESSION[$key])) {
            return false;
        }

        $data = $_SESSION[$key];
        unset($_SESSION[$key]);

        if ($data['expires'] < time()) {
            return false;
        }

        self::createDeviceToken($data['user_id']);
        self::$currentUser = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$data['user_id']]);

        return true;
    }

    public static function getCsrfToken(): string {
        return self::$csrfToken;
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
        session_destroy();
    }
}
