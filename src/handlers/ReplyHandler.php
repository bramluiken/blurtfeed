<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;
use BlurtFeed\Models\Reply;
use BlurtFeed\Models\User;

class ReplyHandler {
    public static function create(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        $content = trim($_POST['content'] ?? '');
        $blurtId = !empty($_POST['blurt_id']) ? (int) $_POST['blurt_id'] : null;
        $parentReplyId = !empty($_POST['parent_reply_id']) ? (int) $_POST['parent_reply_id'] : null;
        $isPrivate = !empty($_POST['is_private']);

        if (empty($content)) {
            Response::error('Content is required');
        }

        if (strlen($content) > 2000) {
            Response::error('Content too long (max 2000 characters)');
        }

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
                // Email already exists - require verification
                if ($existingUser['is_verified']) {
                    // Send magic link for verified users
                    Auth::sendMagicLink($email);
                    Response::error('This email is verified. A login link has been sent to your email.');
                } else {
                    // Email exists but unverified - queue the post for after verification
                    // Create anonymous device token (not linked to user yet)
                    $deviceToken = Auth::createAnonymousDeviceToken();

                    // Queue the post
                    self::queuePendingPost($deviceToken, $email, $name, $content, $blurtId, $parentReplyId, $isPrivate);

                    // Resend verification email
                    $token = $existingUser['verification_token'];
                    $link = Auth::getBaseUrl() . '?verify=' . $token;
                    Auth::sendEmail($email, 'Verify your email', "Click here to verify and publish your post: $link");

                    Response::success('Your post will be published after you verify your email. Check your inbox!');
                }
            } else {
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
        if (!self::checkRateLimit('reply', $userId, 20, 600)) {
            Response::error('Rate limit exceeded. Please wait before replying again.', 429);
        }

        // Handle media uploads
        $mediaUrls = self::handleMediaUpload();

        $replyId = Reply::create($userId, $content, $blurtId, $parentReplyId, $isPrivate, $mediaUrls);

        Response::success('Reply posted', ['id' => $replyId]);
    }

    public static function update(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        $replyId = (int) ($_POST['id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        if (empty($content)) {
            Response::error('Content is required');
        }

        if (strlen($content) > 2000) {
            Response::error('Content too long (max 2000 characters)');
        }

        if (!Reply::canEdit($replyId, Auth::userId())) {
            Response::error('Cannot edit this reply', 403);
        }

        Reply::update($replyId, $content);

        Response::success('Reply updated');
    }

    public static function delete(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        $replyId = (int) ($_POST['id'] ?? 0);
        $reply = Reply::findById($replyId);

        if (!$reply) {
            Response::error('Reply not found', 404);
        }

        // Only admin or author can delete
        if (!Auth::isAdmin() && $reply['user_id'] != Auth::userId()) {
            Response::error('Cannot delete this reply', 403);
        }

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

    private static function handleMediaUpload(): array {
        if (empty($_FILES['media']['name'][0])) {
            return [];
        }

        $uploadedFiles = [];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $maxFiles = 4;

        $files = $_FILES['media'];
        $fileCount = count($files['name']);

        if ($fileCount > $maxFiles) {
            Response::error('Maximum ' . $maxFiles . ' images allowed');
        }

        // Create upload directory
        $uploadDir = __DIR__ . '/../../public/uploads/' . date('Y/m');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $fileSize = $files['size'][$i];
            $fileTmpPath = $files['tmp_name'][$i];
            $fileType = mime_content_type($fileTmpPath);

            if (!in_array($fileType, $allowedTypes)) {
                Response::error('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.');
            }

            if ($fileSize > $maxSize) {
                Response::error('File size exceeds 5MB limit');
            }

            // Generate unique filename
            $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = $uploadDir . '/' . $filename;

            if (move_uploaded_file($fileTmpPath, $destination)) {
                $uploadedFiles[] = '/uploads/' . date('Y/m') . '/' . $filename;
            }
        }

        return $uploadedFiles;
    }

    private static function queuePendingPost(string $deviceToken, string $email, string $name, string $content, ?int $blurtId, ?int $parentReplyId, bool $isPrivate): void {
        \BlurtFeed\Core\Database::query(
            'INSERT INTO pending_posts (device_token, email, name, content, blurt_id, parent_reply_id, is_private) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$deviceToken, $email, $name, $content, $blurtId, $parentReplyId, $isPrivate ? 't' : 'f']
        );
    }

    private static function checkRateLimit(string $action, int $userId, int $maxAttempts, int $windowSeconds): bool {
        $key = $action . '_' . $userId;

        $limit = \BlurtFeed\Core\Database::fetchOne(
            'SELECT * FROM rate_limits WHERE key = ?',
            [$key]
        );

        if (!$limit) {
            \BlurtFeed\Core\Database::query(
                'INSERT INTO rate_limits (key, count, reset_at) VALUES (?, ?, ?)',
                [$key, 1, date('Y-m-d H:i:s', time() + $windowSeconds)]
            );
            return true;
        }

        if (strtotime($limit['reset_at']) < time()) {
            // Reset window
            \BlurtFeed\Core\Database::update('rate_limits', [
                'count' => 1,
                'reset_at' => date('Y-m-d H:i:s', time() + $windowSeconds)
            ], 'key = :key', ['key' => $key]);
            return true;
        }

        if ($limit['count'] >= $maxAttempts) {
            return false;
        }

        \BlurtFeed\Core\Database::query(
            'UPDATE rate_limits SET count = count + 1 WHERE key = ?',
            [$key]
        );

        return true;
    }
}
