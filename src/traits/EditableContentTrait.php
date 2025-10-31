<?php

namespace BlurtFeed\Traits;

use BlurtFeed\Core\Database;

trait EditableContentTrait {
    /**
     * Edit window in seconds (15 minutes)
     */
    private const EDIT_WINDOW_SECONDS = 900;

    /**
     * Check if a user can edit a piece of content
     *
     * @param int $id The content ID
     * @param int $userId The user ID attempting to edit
     * @return bool True if user can edit, false otherwise
     */
    public static function canEdit(int $id, int $userId): bool {
        $item = static::findById($id);

        if (!$item || $item['user_id'] != $userId) {
            return false;
        }

        // Check if within edit window
        $createdAt = strtotime($item['created_at']);
        $cutoff = time() - self::EDIT_WINDOW_SECONDS;

        return $createdAt >= $cutoff;
    }

    /**
     * Get edit history for a piece of content
     *
     * @param int $id The content ID
     * @return array Array of edit history records
     */
    public static function getEditHistory(int $id): array {
        $tableName = static::getEditHistoryTableName();
        $idColumn = static::getIdColumnName();

        return Database::fetchAll(
            "SELECT * FROM {$tableName} WHERE {$idColumn} = ? ORDER BY edited_at DESC",
            [$id]
        );
    }

    /**
     * Get the name of the edit history table
     * Must be implemented by the using class
     *
     * @return string
     */
    abstract protected static function getEditHistoryTableName(): string;

    /**
     * Get the name of the ID column for this content type
     * Must be implemented by the using class
     *
     * @return string
     */
    abstract protected static function getIdColumnName(): string;
}
