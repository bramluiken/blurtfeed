<?php

namespace BlurtFeed\Components;

use BlurtFeed\Core\Database;
use BlurtFeed\Core\Security;
use function BlurtFeed\Core\__;

class Notification {
    public static function getUnreadCount(int $userId): int {
        $result = Database::fetchOne(
            'SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = false',
            [$userId]
        );

        return (int) $result['count'];
    }

    public static function getNotifications(int $userId, int $limit = 50): array {
        return Database::fetchAll(
            'SELECT n.*, u.name as from_user_name, u.is_verified as from_user_verified, u.avatar_url as from_user_avatar
             FROM notifications n
             LEFT JOIN users u ON u.id = n.from_user_id
             WHERE n.user_id = ?
             ORDER BY n.created_at DESC
             LIMIT ?',
            [$userId, $limit]
        );
    }

    public static function markAsRead(int $notificationId, int $userId): void {
        Database::update(
            'notifications',
            ['is_read' => true],
            'id = :id AND user_id = :user_id',
            ['id' => $notificationId, 'user_id' => $userId]
        );
    }

    public static function markAllAsRead(int $userId): void {
        Database::query(
            'UPDATE notifications SET is_read = true WHERE user_id = ? AND is_read = false',
            [$userId]
        );
    }

    public static function render(array $notification): string {
        $fromUser = Security::escapeHtml($notification['from_user_name'] ?? __('notification.unknown_user'));
        $isRead = $notification['is_read'] ? 'read' : 'unread';
        $timestamp = self::formatTimestamp($notification['created_at']);

        $message = self::formatNotificationMessage($notification);
        $link = self::getNotificationLink($notification);
        $viewText = __('ui.view');

        $avatar = $notification['from_user_avatar'] ?? '/uploads/default-avatar.png';

        return <<<HTML
<div class="notification notification--{$isRead}" data-id="{$notification['id']}">
    <img src="{$avatar}" alt="Avatar" class="notification-avatar">
    <div class="notification-content">
        <div class="notification-message">
            <strong>{$fromUser}</strong> {$message}
        </div>
        <div class="notification-time">{$timestamp}</div>
    </div>
    <a href="{$link}" class="notification-link">{$viewText}</a>
</div>
HTML;
    }

    private static function formatNotificationMessage(array $notification): string {
        switch ($notification['type']) {
            case 'reply':
                return __('notification.type_reply');
            case 'mention':
                return __('notification.type_mention');
            case 'reaction':
                return __('notification.type_reaction');
            case 'private_message':
                return __('notification.type_message');
            default:
                return __('notification.type_generic');
        }
    }

    private static function getNotificationLink(array $notification): string {
        if ($notification['reference_type'] === 'blurt') {
            return '/?blurt=' . $notification['reference_id'];
        } else {
            return '/?reply=' . $notification['reference_id'];
        }
    }

    private static function formatTimestamp(string $timestamp): string {
        $time = strtotime($timestamp);
        $diff = time() - $time;

        if ($diff < 60) {
            return __('time.just_now');
        } elseif ($diff < 3600) {
            $mins = (int) floor($diff / 60);
            return $mins === 1 ? __('time.minute_ago', ['count' => $mins]) : __('time.minutes_ago', ['count' => $mins]);
        } elseif ($diff < 86400) {
            $hours = (int) floor($diff / 3600);
            return $hours === 1 ? __('time.hour_ago', ['count' => $hours]) : __('time.hours_ago', ['count' => $hours]);
        } elseif ($diff < 604800) {
            $days = (int) floor($diff / 86400);
            return $days === 1 ? __('time.day_ago', ['count' => $days]) : __('time.days_ago', ['count' => $days]);
        } else {
            return date('M j, Y', $time);
        }
    }
}
