<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;
use BlurtFeed\Models\Reply;
use BlurtFeed\Models\User;
use BlurtFeed\Helpers\RateLimitHelper;
use BlurtFeed\Helpers\MediaUploadHelper;

class ReplyHandler extends BaseHandler {
    public static function create(): void {
        self::validateCsrf();

        $content = trim($_POST['content'] ?? '');
        $blurtId = !empty($_POST['blurt_id']) ? (int) $_POST['blurt_id'] : null;
        $parentReplyId = !empty($_POST['parent_reply_id']) ? (int) $_POST['parent_reply_id'] : null;
        $isPrivate = !empty($_POST['is_private']);

        self::validateContent($content, 2000);

        // Handle guest authentication
        $userId = Auth::userId();

        if (!$userId) {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($name) || empty($email)) {
                Response::error('Name and email are required');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::error('Invalid email address');
            }

            // Check if user exists
            $existingUser = User::findByEmail($email);

            if ($existingUser) {
                // Email already exists - send authentication link (24h expiry)
                Auth::sendEmailAuth($email);
                Response::error('A login link has been sent to your email. Click it to post from this device.');
            } else {
                // Check IP-based rate limit for registration (5 per hour)
                if (!Auth::checkIpRateLimit('registration', 5, 3600)) {
                    Response::error('Too many registration attempts. Please try again later.', 429);
                }

                // Create new user
                $userId = User::create($name, $email);
                $user = User::findById($userId);

                // Send verification email
                $token = $user['verification_token'];
                $link = Auth::getBaseUrl() . '?verify=' . $token;
                Auth::sendEmail($email, 'Verify your email', "Click here to verify: $link");

                // Create device token
                Auth::createDeviceToken($userId);
            }
        }

        // Check rate limit
        if (!RateLimitHelper::check('reply', $userId, 20, 600)) {
            Response::error('Rate limit exceeded. Please wait before replying again.', 429);
        }

        // Handle media uploads
        $mediaUrls = MediaUploadHelper::handleUpload();

        $replyId = Reply::create($userId, $content, $blurtId, $parentReplyId, $isPrivate, $mediaUrls);

        Response::success('Reply posted', ['id' => $replyId]);
    }

    public static function update(): void {
        self::validateCsrf();

        $replyId = (int) ($_POST['id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        self::validateContent($content, 2000);

        if (!Reply::canEdit($replyId, Auth::userId())) {
            Response::error('Cannot edit this reply', 403);
        }

        Reply::update($replyId, $content);

        Response::success('Reply updated');
    }

    public static function delete(): void {
        self::validateCsrf();

        $replyId = (int) ($_POST['id'] ?? 0);
        $reply = Reply::findById($replyId);

        if (!$reply) {
            Response::error('Reply not found', 404);
        }

        // Only admin or author can delete
        self::requireOwnershipOrAdmin($reply);

        Reply::delete($replyId);

        Response::success('Reply deleted');
    }

    public static function getByBlurt(): void {
        $blurtId = (int) ($_GET['blurt_id'] ?? 0);
        $replies = Reply::getByBlurtId($blurtId);

        Response::json($replies);
    }

    public static function getEditHistory(): void {
        $replyId = (int) ($_GET['id'] ?? 0);
        $history = Reply::getEditHistory($replyId);

        Response::json($history);
    }
}
