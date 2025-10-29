<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;

class Blurt {
    public static function create(int $userId, string $content, array $mediaUrls = []): int {
        $id = Database::insert('blurts', [
            'user_id' => $userId,
            'content' => $content,
            'media_urls' => '{' . implode(',', array_map(fn($url) => '"' . addslashes($url) . '"', $mediaUrls)) . '}'
        ]);

        // Extract and save hashtags
        self::extractHashtags($id, $content);

        // Extract and save mentions
        self::extractMentions($id, $content);

        return $id;
    }

    public static function findById(int $id): ?array {
        return Database::fetchOne(
            'SELECT b.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin,
                    (SELECT COUNT(*) FROM replies WHERE blurt_id = b.id AND pending = FALSE) as reply_count,
                    (SELECT COUNT(*) FROM reactions WHERE blurt_id = b.id) as reaction_count
             FROM blurts b
             JOIN users u ON u.id = b.user_id
             WHERE b.id = ? AND b.pending = FALSE',
            [$id]
        );
    }

    public static function getFeed(int $limit = 20, ?string $before = null): array {
        $sql = 'SELECT b.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                       (SELECT COUNT(*) FROM replies WHERE blurt_id = b.id AND pending = FALSE) as reply_count,
                       (SELECT COUNT(*) FROM reactions WHERE blurt_id = b.id) as reaction_count
                FROM blurts b
                JOIN users u ON u.id = b.user_id
                WHERE b.pending = FALSE';

        $params = [$limit];

        if ($before) {
            $sql .= ' AND b.created_at < ?';
            array_unshift($params, $before);
        }

        $sql .= ' ORDER BY b.is_pinned DESC, b.created_at DESC LIMIT ?';

        return Database::fetchAll($sql, $params);
    }

    public static function getPinned(): array {
        return Database::fetchAll(
            'SELECT b.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    (SELECT COUNT(*) FROM replies WHERE blurt_id = b.id AND pending = FALSE) as reply_count,
                    (SELECT COUNT(*) FROM reactions WHERE blurt_id = b.id) as reaction_count
             FROM blurts b
             JOIN users u ON u.id = b.user_id
             WHERE b.is_pinned = true AND b.pending = FALSE
             ORDER BY b.created_at DESC'
        );
    }

    public static function update(int $id, string $content): void {
        $current = self::findById($id);

        if (!$current) {
            return;
        }

        Database::beginTransaction();

        try {
            // Save edit history
            Database::insert('blurt_edits', [
                'blurt_id' => $id,
                'previous_content' => $current['content']
            ]);

            // Update blurt
            Database::update('blurts', [
                'content' => $content,
                'edited_at' => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $id]);

            // Re-extract hashtags and mentions
            Database::delete('post_hashtags', 'blurt_id = ?', [$id]);
            Database::delete('mentions', 'blurt_id = ?', [$id]);

            self::extractHashtags($id, $content);
            self::extractMentions($id, $content);

            Database::commit();
        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public static function delete(int $id): void {
        Database::delete('blurts', 'id = ?', [$id]);
    }

    public static function togglePin(int $id): bool {
        $blurt = self::findById($id);

        if (!$blurt) {
            return false;
        }

        Database::update('blurts', [
            'is_pinned' => $blurt['is_pinned'] ? 'f' : 't'
        ], 'id = :id', ['id' => $id]);

        return true;
    }

    public static function canEdit(int $blurtId, int $userId): bool {
        $blurt = self::findById($blurtId);

        if (!$blurt || $blurt['user_id'] != $userId) {
            return false;
        }

        // Check if within 15 minute window
        $createdAt = strtotime($blurt['created_at']);
        $fifteenMinutesAgo = time() - (15 * 60);

        return $createdAt >= $fifteenMinutesAgo;
    }

    public static function getEditHistory(int $blurtId): array {
        return Database::fetchAll(
            'SELECT * FROM blurt_edits WHERE blurt_id = ? ORDER BY edited_at DESC',
            [$blurtId]
        );
    }

    private static function extractHashtags(int $blurtId, string $content): void {
        preg_match_all('/#(\w+)/', $content, $matches);

        foreach ($matches[1] as $tag) {
            $tag = strtolower($tag);

            // Upsert hashtag
            $existing = Database::fetchOne('SELECT id FROM hashtags WHERE tag = ?', [$tag]);

            if ($existing) {
                Database::query(
                    'UPDATE hashtags SET usage_count = usage_count + 1, last_used_at = NOW() WHERE id = ?',
                    [$existing['id']]
                );
                $hashtagId = $existing['id'];
            } else {
                $hashtagId = Database::insert('hashtags', ['tag' => $tag]);
            }

            // Link to blurt
            Database::query(
                'INSERT INTO post_hashtags (hashtag_id, blurt_id) VALUES (?, ?)
                 ON CONFLICT DO NOTHING',
                [$hashtagId, $blurtId]
            );
        }
    }

    private static function extractMentions(int $blurtId, string $content): void {
        preg_match_all('/@(\w+)/', $content, $matches);

        foreach ($matches[1] as $username) {
            $user = Database::fetchOne('SELECT id FROM users WHERE name = ? AND is_verified = true', [$username]);

            if ($user) {
                Database::insert('mentions', [
                    'user_id' => $user['id'],
                    'blurt_id' => $blurtId
                ]);

                // Create notification
                Database::insert('notifications', [
                    'user_id' => $user['id'],
                    'type' => 'mention',
                    'reference_id' => $blurtId,
                    'reference_type' => 'blurt',
                    'from_user_id' => Database::fetchOne('SELECT user_id FROM blurts WHERE id = ?', [$blurtId])['user_id']
                ]);
            }
        }
    }
}
