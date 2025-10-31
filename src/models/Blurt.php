<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;
use BlurtFeed\Traits\ContentProcessingTrait;
use BlurtFeed\Traits\EditableContentTrait;
use BlurtFeed\Traits\UpdatableContentTrait;

class Blurt {
    use ContentProcessingTrait;
    use EditableContentTrait;
    use UpdatableContentTrait;
    public static function create(int $userId, string $content, array $mediaUrls = []): int {
        $id = Database::insert('blurts', [
            'user_id' => $userId,
            'content' => $content,
            'media_urls' => '{' . implode(',', array_map(fn($url) => '"' . addslashes($url) . '"', $mediaUrls)) . '}'
        ]);

        // Extract and save hashtags
        self::extractHashtags($id, $content, 'blurt');

        // Extract and save mentions
        self::extractMentions($id, $content, $userId, 'blurt');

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

    /**
     * Reprocess content after update (re-extract hashtags and mentions)
     */
    protected static function reprocessContent(int $id, string $content, array $current): void {
        Database::delete('post_hashtags', 'blurt_id = ?', [$id]);
        Database::delete('mentions', 'blurt_id = ?', [$id]);

        self::extractHashtags($id, $content, 'blurt');
        self::extractMentions($id, $content, $current['user_id'], 'blurt');
    }

    /**
     * Get the main table name
     */
    protected static function getTableName(): string {
        return 'blurts';
    }

    /**
     * Get the edit history table name
     */
    protected static function getEditHistoryTableName(): string {
        return 'blurt_edits';
    }

    /**
     * Get the ID column name
     */
    protected static function getIdColumnName(): string {
        return 'blurt_id';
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
}
