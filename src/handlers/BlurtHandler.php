<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;
use BlurtFeed\Core\Security;
use BlurtFeed\Models\Blurt;

class BlurtHandler {
    public static function create(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        if (!Auth::isAdmin()) {
            Response::error('Only admins can create blurts', 403);
        }

        $content = trim($_POST['content'] ?? '');

        if (empty($content)) {
            Response::error('Content is required');
        }

        if (strlen($content) > 5000) {
            Response::error('Content too long (max 5000 characters)');
        }

        // Check rate limit
        if (!self::checkRateLimit('post', Auth::userId(), 10, 600)) {
            Response::error('Rate limit exceeded. Please wait before posting again.', 429);
        }

        // Handle media uploads
        $mediaUrls = self::handleMediaUpload();

        $blurtId = Blurt::create(Auth::userId(), $content, $mediaUrls);

        Response::success('Blurt created', ['id' => $blurtId]);
    }

    public static function update(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        $blurtId = (int) ($_POST['id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        if (empty($content)) {
            Response::error('Content is required');
        }

        if (strlen($content) > 5000) {
            Response::error('Content too long (max 5000 characters)');
        }

        if (!Blurt::canEdit($blurtId, Auth::userId())) {
            Response::error('Cannot edit this blurt', 403);
        }

        Blurt::update($blurtId, $content);

        Response::success('Blurt updated');
    }

    public static function delete(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        $blurtId = (int) ($_POST['id'] ?? 0);
        $blurt = Blurt::findById($blurtId);

        if (!$blurt) {
            Response::error('Blurt not found', 404);
        }

        // Only admin or author can delete
        if (!Auth::isAdmin() && $blurt['user_id'] != Auth::userId()) {
            Response::error('Cannot delete this blurt', 403);
        }

        Blurt::delete($blurtId);

        Response::success('Blurt deleted');
    }

    public static function togglePin(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }

        if (!Auth::isAdmin()) {
            Response::error('Only admins can pin blurts', 403);
        }

        $blurtId = (int) ($_POST['id'] ?? 0);

        if (!Blurt::togglePin($blurtId)) {
            Response::error('Blurt not found', 404);
        }

        Response::success('Blurt pin toggled');
    }

    public static function getEditHistory(): void {
        $blurtId = (int) ($_GET['id'] ?? 0);
        $history = Blurt::getEditHistory($blurtId);

        Response::json($history);
    }

    private static function handleMediaUpload(): array {
        if (empty($_FILES['media']['name'][0])) {
            return [];
        }

        $uploadedFiles = [];
        $maxFiles = 4;

        $files = $_FILES['media'];
        $fileCount = count($files['name']);

        if ($fileCount > $maxFiles) {
            Response::error('Maximum ' . $maxFiles . ' images allowed');
        }

        for ($i = 0; $i < $fileCount; $i++) {
            // Reconstruct single file array for Security helper
            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];

            // Use Security class for validation and AVIF conversion
            $result = Security::validateAndConvertUpload($file);

            if (!$result['valid']) {
                Response::error($result['error']);
            }

            $uploadedFiles[] = $result['url'];
        }

        return $uploadedFiles;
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
