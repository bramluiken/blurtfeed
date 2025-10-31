<?php

namespace BlurtFeed\Traits;

use BlurtFeed\Core\Database;

trait UpdatableContentTrait {
    /**
     * Update content with transaction, edit history, and content reprocessing
     *
     * @param int $id The content ID
     * @param string $content The new content
     * @return void
     */
    public static function update(int $id, string $content): void {
        $current = static::findById($id);

        if (!$current) {
            return;
        }

        Database::beginTransaction();

        try {
            // Save edit history
            static::saveEditHistory($id, $current['content']);

            // Update content
            static::updateContent($id, $content);

            // Re-extract hashtags and mentions
            static::reprocessContent($id, $content, $current);

            Database::commit();
        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Save the previous content to edit history
     *
     * @param int $id The content ID
     * @param string $previousContent The previous content
     * @return void
     */
    protected static function saveEditHistory(int $id, string $previousContent): void {
        $table = static::getEditHistoryTableName();
        $idColumn = static::getIdColumnName();

        Database::insert($table, [
            $idColumn => $id,
            'previous_content' => $previousContent
        ]);
    }

    /**
     * Update the content in the database
     *
     * @param int $id The content ID
     * @param string $content The new content
     * @return void
     */
    protected static function updateContent(int $id, string $content): void {
        $table = static::getTableName();

        Database::update($table, [
            'content' => $content,
            'edited_at' => date('Y-m-d H:i:s')
        ], 'id = :id', ['id' => $id]);
    }

    /**
     * Reprocess content (re-extract hashtags and mentions)
     *
     * @param int $id The content ID
     * @param string $content The new content
     * @param array $current The current content data
     * @return void
     */
    abstract protected static function reprocessContent(int $id, string $content, array $current): void;

    /**
     * Get the name of the main table
     *
     * @return string
     */
    abstract protected static function getTableName(): string;

    /**
     * Get the name of the edit history table
     *
     * @return string
     */
    abstract protected static function getEditHistoryTableName(): string;

    /**
     * Get the name of the ID column for this content type
     *
     * @return string
     */
    abstract protected static function getIdColumnName(): string;
}
