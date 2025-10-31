<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;
use BlurtFeed\Helpers\NotificationHelper;

class Reaction {
    public static function toggle(int $userId, ?int $blurtId = null, ?int $replyId = null): bool {
        // Check if reaction exists
        if ($blurtId) {
            $existing = Database::fetchOne(
                'SELECT id FROM reactions WHERE user_id = ? AND blurt_id = ?',
                [$userId, $blurtId]
            );
        } else {
            $existing = Database::fetchOne(
                'SELECT id FROM reactions WHERE user_id = ? AND reply_id = ?',
                [$userId, $replyId]
            );
        }

        if ($existing) {
            // Remove reaction
            Database::delete('reactions', 'id = ?', [$existing['id']]);
            return false;
        } else {
            // Add reaction
            Database::insert('reactions', [
                'user_id' => $userId,
                'blurt_id' => $blurtId,
                'reply_id' => $replyId,
                'reaction_type' => 'heart'
            ]);

            // Create notification for content author
            if ($blurtId) {
                NotificationHelper::notifyBlurtAuthor($blurtId, 'reaction', $blurtId, 'blurt', $userId);
            } else {
                NotificationHelper::notifyReplyAuthor($replyId, 'reaction', $replyId, 'reply', $userId);
            }

            return true;
        }
    }

    public static function getByBlurtId(int $blurtId): array {
        return Database::fetchAll(
            'SELECT r.*, u.name as user_name, u.is_verified as user_verified, u.avatar_url as user_avatar
             FROM reactions r
             JOIN users u ON u.id = r.user_id
             WHERE r.blurt_id = ?
             ORDER BY r.created_at DESC',
            [$blurtId]
        );
    }

    public static function getByReplyId(int $replyId): array {
        return Database::fetchAll(
            'SELECT r.*, u.name as user_name, u.is_verified as user_verified, u.avatar_url as user_avatar
             FROM reactions r
             JOIN users u ON u.id = r.user_id
             WHERE r.reply_id = ?
             ORDER BY r.created_at DESC',
            [$replyId]
        );
    }

    public static function hasUserReacted(int $userId, ?int $blurtId = null, ?int $replyId = null): bool {
        if ($blurtId) {
            $result = Database::fetchOne(
                'SELECT id FROM reactions WHERE user_id = ? AND blurt_id = ?',
                [$userId, $blurtId]
            );
        } else {
            $result = Database::fetchOne(
                'SELECT id FROM reactions WHERE user_id = ? AND reply_id = ?',
                [$userId, $replyId]
            );
        }

        return $result !== null;
    }
}
