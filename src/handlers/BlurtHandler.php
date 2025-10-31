<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;
use BlurtFeed\Models\Blurt;
use BlurtFeed\Helpers\RateLimitHelper;
use BlurtFeed\Helpers\MediaUploadHelper;

class BlurtHandler extends BaseHandler {
    public static function create(): void {
        self::validateCsrf();
        self::requireAdmin();

        $content = trim($_POST['content'] ?? '');
        self::validateContent($content);

        // Check rate limit
        if (!RateLimitHelper::check('post', Auth::userId(), 10, 600)) {
            Response::error('Rate limit exceeded. Please wait before posting again.', 429);
        }

        // Handle media uploads
        $mediaUrls = MediaUploadHelper::handleUpload();

        $blurtId = Blurt::create(Auth::userId(), $content, $mediaUrls);

        Response::success('Blurt created', ['id' => $blurtId]);
    }

    public static function update(): void {
        self::validateCsrf();

        $blurtId = (int) ($_POST['id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        self::validateContent($content);

        if (!Blurt::canEdit($blurtId, Auth::userId())) {
            Response::error('Cannot edit this blurt', 403);
        }

        Blurt::update($blurtId, $content);

        Response::success('Blurt updated');
    }

    public static function delete(): void {
        self::validateCsrf();

        $blurtId = (int) ($_POST['id'] ?? 0);
        $blurt = Blurt::findById($blurtId);

        if (!$blurt) {
            Response::error('Blurt not found', 404);
        }

        // Only admin or author can delete
        self::requireOwnershipOrAdmin($blurt);

        Blurt::delete($blurtId);

        Response::success('Blurt deleted');
    }

    public static function togglePin(): void {
        self::validateCsrf();
        self::requireAdmin();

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
}
