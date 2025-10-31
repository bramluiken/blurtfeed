<?php

namespace BlurtFeed\Traits;

use BlurtFeed\Core\Database;
use BlurtFeed\Helpers\NotificationHelper;

trait ContentProcessingTrait {
    /**
     * Extract hashtags from content and link them to a post
     *
     * @param int $id The post ID (blurt or reply)
     * @param string $content The content to extract hashtags from
     * @param string $type The type of post ('blurt' or 'reply')
     */
    protected static function extractHashtags(int $id, string $content, string $type): void {
        preg_match_all('/#(\w+)/', $content, $matches);

        $columnName = $type === 'blurt' ? 'blurt_id' : 'reply_id';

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

            // Link to post
            Database::query(
                "INSERT INTO post_hashtags (hashtag_id, {$columnName}) VALUES (?, ?)
                 ON CONFLICT DO NOTHING",
                [$hashtagId, $id]
            );
        }
    }

    /**
     * Extract mentions from content and create notifications
     *
     * @param int $id The post ID (blurt or reply)
     * @param string $content The content to extract mentions from
     * @param int $fromUserId The user who created the post
     * @param string $type The type of post ('blurt' or 'reply')
     */
    protected static function extractMentions(int $id, string $content, int $fromUserId, string $type): void {
        preg_match_all('/@(\w+)/', $content, $matches);

        $columnName = $type === 'blurt' ? 'blurt_id' : 'reply_id';

        foreach ($matches[1] as $username) {
            $user = Database::fetchOne('SELECT id FROM users WHERE name = ? AND is_verified = true', [$username]);

            if ($user && $user['id'] != $fromUserId) {
                Database::insert('mentions', [
                    'user_id' => $user['id'],
                    $columnName => $id
                ]);

                // Create notification
                NotificationHelper::create($user['id'], 'mention', $id, $type, $fromUserId);
            }
        }
    }
}
