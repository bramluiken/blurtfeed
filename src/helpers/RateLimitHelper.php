<?php

namespace BlurtFeed\Helpers;

use BlurtFeed\Core\Database;

class RateLimitHelper {
    /**
     * Check if a user has exceeded the rate limit for a specific action
     *
     * @param string $action The action being rate limited (e.g., 'post', 'login')
     * @param int $userId The user ID to check
     * @param int $maxAttempts Maximum number of attempts allowed
     * @param int $windowSeconds Time window in seconds
     * @return bool True if within rate limit, false if exceeded
     */
    public static function check(string $action, int $userId, int $maxAttempts, int $windowSeconds): bool {
        $key = $action . '_' . $userId;

        $limit = Database::fetchOne(
            'SELECT * FROM rate_limits WHERE key = ?',
            [$key]
        );

        if (!$limit) {
            Database::query(
                'INSERT INTO rate_limits (key, count, reset_at) VALUES (?, ?, ?)',
                [$key, 1, date('Y-m-d H:i:s', time() + $windowSeconds)]
            );
            return true;
        }

        if (strtotime($limit['reset_at']) < time()) {
            // Reset window
            Database::update('rate_limits', [
                'count' => 1,
                'reset_at' => date('Y-m-d H:i:s', time() + $windowSeconds)
            ], 'key = :key', ['key' => $key]);
            return true;
        }

        if ($limit['count'] >= $maxAttempts) {
            return false;
        }

        Database::query(
            'UPDATE rate_limits SET count = count + 1 WHERE key = ?',
            [$key]
        );

        return true;
    }
}
