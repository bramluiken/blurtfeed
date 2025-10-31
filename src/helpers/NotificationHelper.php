<?php

namespace BlurtFeed\Helpers;

use BlurtFeed\Core\Database;

class NotificationHelper {
    /**
     * Create a notification for a user
     *
     * @param int $recipientUserId The user who will receive the notification
     * @param string $type The type of notification (mention, reply, reaction, etc.)
     * @param int $referenceId The ID of the referenced content
     * @param string $referenceType The type of referenced content (blurt, reply)
     * @param int $fromUserId The user who triggered the notification
     * @return void
     */
    public static function create(
        int $recipientUserId,
        string $type,
        int $referenceId,
        string $referenceType,
        int $fromUserId
    ): void {
        // Don't notify yourself
        if ($recipientUserId === $fromUserId) {
            return;
        }

        Database::insert('notifications', [
            'user_id' => $recipientUserId,
            'type' => $type,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'from_user_id' => $fromUserId
        ]);
    }

    /**
     * Create a notification for the author of a blurt
     *
     * @param int $blurtId The blurt ID
     * @param string $type The notification type
     * @param int $referenceId The reference ID (usually a reply or reaction)
     * @param string $referenceType The reference type
     * @param int $fromUserId The user who triggered the notification
     * @return void
     */
    public static function notifyBlurtAuthor(
        int $blurtId,
        string $type,
        int $referenceId,
        string $referenceType,
        int $fromUserId
    ): void {
        $blurt = Database::fetchOne('SELECT user_id FROM blurts WHERE id = ?', [$blurtId]);

        if ($blurt && $blurt['user_id'] != $fromUserId) {
            self::create($blurt['user_id'], $type, $referenceId, $referenceType, $fromUserId);
        }
    }

    /**
     * Create a notification for the author of a reply
     *
     * @param int $replyId The reply ID
     * @param string $type The notification type
     * @param int $referenceId The reference ID (usually another reply or reaction)
     * @param string $referenceType The reference type
     * @param int $fromUserId The user who triggered the notification
     * @return void
     */
    public static function notifyReplyAuthor(
        int $replyId,
        string $type,
        int $referenceId,
        string $referenceType,
        int $fromUserId
    ): void {
        $reply = Database::fetchOne('SELECT user_id FROM replies WHERE id = ?', [$replyId]);

        if ($reply && $reply['user_id'] != $fromUserId) {
            self::create($reply['user_id'], $type, $referenceId, $referenceType, $fromUserId);
        }
    }
}
