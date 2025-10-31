<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;
use BlurtFeed\Traits\ContentProcessingTrait;
use BlurtFeed\Traits\EditableContentTrait;
use BlurtFeed\Traits\UpdatableContentTrait;
use BlurtFeed\Helpers\NotificationHelper;

class Reply {
    use ContentProcessingTrait;
    use EditableContentTrait;
    use UpdatableContentTrait;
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
            self::extractHashtags($id, $content, 'reply');
            self::extractMentions($id, $content, $userId, 'reply');
        }

        // Create notification for blurt author or parent reply author
        if ($blurtId) {
            NotificationHelper::notifyBlurtAuthor($blurtId, 'reply', $id, 'reply', $userId);
        } elseif ($parentReplyId) {
            NotificationHelper::notifyReplyAuthor($parentReplyId, 'reply', $id, 'reply', $userId);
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

    /**
     * Reprocess content after update (re-extract hashtags and mentions if not private)
     */
    protected static function reprocessContent(int $id, string $content, array $current): void {
        if (!$current['is_private']) {
            Database::delete('post_hashtags', 'reply_id = ?', [$id]);
            Database::delete('mentions', 'reply_id = ?', [$id]);

            self::extractHashtags($id, $content, 'reply');
            self::extractMentions($id, $content, $current['user_id'], 'reply');
        }
    }

    /**
     * Get the main table name
     */
    protected static function getTableName(): string {
        return 'replies';
    }

    /**
     * Get the edit history table name
     */
    protected static function getEditHistoryTableName(): string {
        return 'reply_edits';
    }

    /**
     * Get the ID column name
     */
    protected static function getIdColumnName(): string {
        return 'reply_id';
    }

    public static function delete(int $id): void {
        Database::delete('replies', 'id = ?', [$id]);
    }
}
