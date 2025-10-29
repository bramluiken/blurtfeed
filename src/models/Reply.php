<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;

class Reply {
    public static function create(int $userId, string $content, ?int $blurtId = null, ?int $parentReplyId = null, bool $isPrivate = false, array $mediaUrls = []): int {
        $id = Database::insert('replies', [
            'user_id' => $userId,
            'content' => $content,
            'blurt_id' => $blurtId,
            'parent_reply_id' => $parentReplyId,
            'is_private' => $isPrivate ? 't' : 'f',
            'media_urls' => '{' . implode(',', array_map(fn($url) => '"' . addslashes($url) . '"', $mediaUrls)) . '}'
        ]);

        // Extract hashtags and mentions
        if (!$isPrivate) {
            self::extractHashtags($id, $content);
            self::extractMentions($id, $content, $userId);
        }

        // Create notification for blurt author or parent reply author
        if ($blurtId) {
            $blurt = Database::fetchOne('SELECT user_id FROM blurts WHERE id = ?', [$blurtId]);
            if ($blurt && $blurt['user_id'] != $userId) {
                Database::insert('notifications', [
                    'user_id' => $blurt['user_id'],
                    'type' => 'reply',
                    'reference_id' => $id,
                    'reference_type' => 'reply',
                    'from_user_id' => $userId
                ]);
            }
        } elseif ($parentReplyId) {
            $parent = Database::fetchOne('SELECT user_id FROM replies WHERE id = ?', [$parentReplyId]);
            if ($parent && $parent['user_id'] != $userId) {
                Database::insert('notifications', [
                    'user_id' => $parent['user_id'],
                    'type' => 'reply',
                    'reference_id' => $id,
                    'reference_type' => 'reply',
                    'from_user_id' => $userId
                ]);
            }
        }

        return $id;
    }

    public static function findById(int $id): ?array {
        return Database::fetchOne(
            'SELECT r.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    (SELECT COUNT(*) FROM reactions WHERE reply_id = r.id) as reaction_count
             FROM replies r
             JOIN users u ON u.id = r.user_id
             WHERE r.id = ? AND r.pending = FALSE',
            [$id]
        );
    }

    public static function getByBlurtId(int $blurtId, int $limit = 50): array {
        return Database::fetchAll(
            'SELECT r.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    (SELECT COUNT(*) FROM reactions WHERE reply_id = r.id) as reaction_count
             FROM replies r
             JOIN users u ON u.id = r.user_id
             WHERE r.blurt_id = ? AND r.parent_reply_id IS NULL AND r.pending = FALSE
             ORDER BY r.created_at ASC
             LIMIT ?',
            [$blurtId, $limit]
        );
    }

    public static function getByParentId(int $parentReplyId): array {
        return Database::fetchAll(
            'SELECT r.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    (SELECT COUNT(*) FROM reactions WHERE reply_id = r.id) as reaction_count
             FROM replies r
             JOIN users u ON u.id = r.user_id
             WHERE r.parent_reply_id = ? AND r.pending = FALSE
             ORDER BY r.created_at ASC',
            [$parentReplyId]
        );
    }

    public static function getPrivateMessages(int $userId, int $limit = 50): array {
        return Database::fetchAll(
            'SELECT r.*, u.name as author_name, u.is_verified as author_verified, u.avatar_url as author_avatar
             FROM replies r
             JOIN users u ON u.id = r.user_id
             WHERE r.is_private = true AND r.pending = FALSE AND (r.user_id = ? OR ? IN (
                 SELECT user_id FROM users WHERE is_admin = true
             ))
             ORDER BY r.created_at DESC
             LIMIT ?',
            [$userId, $userId, $limit]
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
            Database::insert('reply_edits', [
                'reply_id' => $id,
                'previous_content' => $current['content']
            ]);

            // Update reply
            Database::update('replies', [
                'content' => $content,
                'edited_at' => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $id]);

            // Re-extract hashtags and mentions if not private
            if (!$current['is_private']) {
                Database::delete('post_hashtags', 'reply_id = ?', [$id]);
                Database::delete('mentions', 'reply_id = ?', [$id]);

                self::extractHashtags($id, $content);
                self::extractMentions($id, $content, $current['user_id']);
            }

            Database::commit();
        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public static function delete(int $id): void {
        Database::delete('replies', 'id = ?', [$id]);
    }

    public static function canEdit(int $replyId, int $userId): bool {
        $reply = self::findById($replyId);

        if (!$reply || $reply['user_id'] != $userId) {
            return false;
        }

        // Check if within 15 minute window
        $createdAt = strtotime($reply['created_at']);
        $fifteenMinutesAgo = time() - (15 * 60);

        return $createdAt >= $fifteenMinutesAgo;
    }

    public static function getEditHistory(int $replyId): array {
        return Database::fetchAll(
            'SELECT * FROM reply_edits WHERE reply_id = ? ORDER BY edited_at DESC',
            [$replyId]
        );
    }

    private static function extractHashtags(int $replyId, string $content): void {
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

            // Link to reply
            Database::query(
                'INSERT INTO post_hashtags (hashtag_id, reply_id) VALUES (?, ?)
                 ON CONFLICT DO NOTHING',
                [$hashtagId, $replyId]
            );
        }
    }

    private static function extractMentions(int $replyId, string $content, int $fromUserId): void {
        preg_match_all('/@(\w+)/', $content, $matches);

        foreach ($matches[1] as $username) {
            $user = Database::fetchOne('SELECT id FROM users WHERE name = ? AND is_verified = true', [$username]);

            if ($user && $user['id'] != $fromUserId) {
                Database::insert('mentions', [
                    'user_id' => $user['id'],
                    'reply_id' => $replyId
                ]);

                // Create notification
                Database::insert('notifications', [
                    'user_id' => $user['id'],
                    'type' => 'mention',
                    'reference_id' => $replyId,
                    'reference_type' => 'reply',
                    'from_user_id' => $fromUserId
                ]);
            }
        }
    }
}
