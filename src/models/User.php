<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;

class User {
    public static function findByEmail(string $email): ?array {
        return Database::fetchOne('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function findById(int $id): ?array {
        return Database::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function create(string $name, string $email): int {
        $verificationToken = bin2hex(random_bytes(32));

        return Database::insert('users', [
            'name' => $name,
            'email' => $email,
            'is_admin' => 'f',
            'verification_token' => $verificationToken
        ]);
    }

    public static function createAdmin(string $name, string $email): int {
        $verificationToken = bin2hex(random_bytes(32));

        return Database::insert('users', [
            'name' => $name,
            'email' => $email,
            'is_admin' => 't',
            'is_verified' => 't', // Auto-verify admin
            'verification_token' => $verificationToken
        ]);
    }

    public static function getDeviceTokens(int $userId): array {
        return Database::fetchAll(
            'SELECT token, user_agent, last_used_at, created_at
             FROM device_tokens
             WHERE user_id = ?
             ORDER BY last_used_at DESC',
            [$userId]
        );
    }

    public static function revokeDeviceToken(int $userId, string $token): bool {
        $count = Database::delete(
            'device_tokens',
            'user_id = :user_id AND token = :token',
            ['user_id' => $userId, 'token' => $token]
        );

        return $count > 0;
    }

    public static function getAllUsers(int $limit = 50, int $offset = 0): array {
        return Database::fetchAll(
            'SELECT id, name, email, is_admin, is_verified, created_at, last_seen_at,
                    (SELECT COUNT(*) FROM blurts WHERE user_id = users.id) as blurt_count,
                    (SELECT COUNT(*) FROM replies WHERE user_id = users.id) as reply_count
             FROM users
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public static function makeAdmin(int $userId): void {
        Database::update('users', ['is_admin' => 't'], 'id = :id', ['id' => $userId]);
    }

    public static function verifyUser(int $userId): void {
        Database::update(
            'users',
            ['is_verified' => 't', 'verification_token' => null],
            'id = :id',
            ['id' => $userId]
        );
    }

    public static function deleteUser(int $userId): void {
        // Check if this is an admin
        $user = self::findById($userId);
        if ($user && $user['is_admin']) {
            // Count total admins
            $adminCount = Database::fetchOne('SELECT COUNT(*) as count FROM users WHERE is_admin = true');
            if ($adminCount && $adminCount['count'] <= 1) {
                throw new \Exception('Cannot delete the last admin');
            }
        }

        Database::delete('users', 'id = ?', [$userId]);
    }

    public static function updateAvatar(int $userId, string $avatarUrl): void {
        Database::update('users', ['avatar_url' => $avatarUrl], 'id = :id', ['id' => $userId]);
    }

    public static function getUserPosts(int $userId, int $limit = 50): array {
        $blurts = Database::fetchAll(
            'SELECT id, content, media_urls, created_at, edited_at, \'blurt\' as type
             FROM blurts
             WHERE user_id = ? AND pending = FALSE
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $limit]
        );

        $replies = Database::fetchAll(
            'SELECT id, content, media_urls, created_at, edited_at, blurt_id, parent_reply_id, \'reply\' as type
             FROM replies
             WHERE user_id = ? AND is_private = false AND pending = FALSE
             ORDER BY created_at DESC
             LIMIT ?',
            [$userId, $limit]
        );

        $posts = array_merge($blurts, $replies);
        usort($posts, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));

        return array_slice($posts, 0, $limit);
    }
}
