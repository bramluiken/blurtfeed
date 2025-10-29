<?php

namespace BlurtFeed\Models;

use BlurtFeed\Core\Database;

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
                $blurt = Database::fetchOne('SELECT user_id FROM blurts WHERE id = ?', [$blurtId]);
                if ($blurt && $blurt['user_id'] != $userId) {
                    Database::insert('notifications', [
                        'user_id' => $blurt['user_id'],
                        'type' => 'reaction',
                        'reference_id' => $blurtId,
                        'reference_type' => 'blurt',
                        'from_user_id' => $userId
                    ]);
                }
            } else {
                $reply = Database::fetchOne('SELECT user_id FROM replies WHERE id = ?', [$replyId]);
                if ($reply && $reply['user_id'] != $userId) {
                    Database::insert('notifications', [
                        'user_id' => $reply['user_id'],
                        'type' => 'reaction',
                        'reference_id' => $replyId,
                        'reference_type' => 'reply',
                        'from_user_id' => $userId
                    ]);
                }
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
