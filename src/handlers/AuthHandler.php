<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;
use BlurtFeed\Models\Reaction;

class AuthHandler {
    // Unified email authentication handler
    public static function emailAuth(): void {
        $token = $_GET['auth'] ?? $_GET['magic'] ?? '';

        if (empty($token)) {
            Response::error('Invalid authentication token');
        }

        if (Auth::verifyEmailAuth($token)) {
            Response::redirect('/?logged_in=1');
        } else {
            Response::error('Invalid or expired link. Please request a new one.');
        }
    }

    // Backward compatibility: old verification token format (from users table)
    public static function verify(): void {
        $token = $_GET['verify'] ?? '';

        if (empty($token)) {
            Response::error('Invalid verification token');
        }

        if (Auth::verifyEmail($token)) {
            Response::redirect('/?verified=1');
        } else {
            Response::error('Invalid or expired verification token');
        }
    }

    public static function logout(): void {
        Auth::logout();
        Response::redirect('/');
    }

    public static function react(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        if (!Auth::isAuthenticated()) {
            Response::error('You must be logged in to react', 401);
        }

        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if (!in_array($type, ['blurt', 'reply'])) {
            Response::error('Invalid type');
        }

        $blurtId = $type === 'blurt' ? $id : null;
        $replyId = $type === 'reply' ? $id : null;

        $added = Reaction::toggle(Auth::userId(), $blurtId, $replyId);

        Response::success($added ? 'Reaction added' : 'Reaction removed', ['reacted' => $added]);
    }

    public static function getNotifications(): void {
        if (!Auth::isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }

        $notifications = \BlurtFeed\Components\Notification::getNotifications(Auth::userId());

        Response::json($notifications);
    }

    public static function markNotificationRead(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        if (!Auth::isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }

        $notificationId = (int) ($_POST['id'] ?? 0);

        \BlurtFeed\Components\Notification::markAsRead($notificationId, Auth::userId());

        Response::success('Notification marked as read');
    }

    public static function markAllNotificationsRead(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        if (!Auth::isAuthenticated()) {
            Response::error('Unauthorized', 401);
        }

        \BlurtFeed\Components\Notification::markAllAsRead(Auth::userId());

        Response::success('All notifications marked as read');
    }
}
