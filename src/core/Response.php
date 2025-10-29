<?php

namespace BlurtFeed\Core;

use function BlurtFeed\Core\__;

class Response {
    public static function json(mixed $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function html(string $content, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: text/html; charset=UTF-8');
        echo $content;
        exit;
    }

    public static function redirect(string $url, int $statusCode = 302): void {
        http_response_code($statusCode);
        header('Location: ' . $url);
        exit;
    }

    public static function error(string $message, int $statusCode = 400): void {
        self::json(['error' => $message], $statusCode);
    }

    public static function success(string $message, mixed $data = null): void {
        $response = ['success' => true, 'message' => $message];
        if ($data !== null) {
            $response['data'] = $data;
        }
        self::json($response);
    }

    public static function notFound(string $message = 'Not found'): void {
        self::error($message, 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): void {
        self::error($message, 401);
    }

    public static function forbidden(string $message = 'Forbidden'): void {
        self::error($message, 403);
    }

    public static function serverError(string $message = 'Internal server error'): void {
        self::error($message, 500);
    }

    public static function render(string $title, string $body, array $data = []): void {
        $user = Auth::user();
        $csrfToken = Auth::getCsrfToken();

        // Escape title for safe output in HTML
        $titleEscaped = Security::escapeHtml($title);
        $csrfTokenEscaped = Security::escapeAttribute($csrfToken);

        // Get translations
        $siteName = __('page.site_name');
        $siteTitle = __('ui.site_title');
        $feedText = __('nav.feed');
        $heartEmoji = __('emoji.heart');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$titleEscaped} - {$siteName}</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <h1 class="site-title"><a href="/">{$siteTitle}</a></h1>
            <nav class="site-nav">
                <a href="/">{$feedText}</a>
HTML;

        if ($user) {
            $userName = Security::escapeHtml($user['name']);
            $unreadCount = (int)($data['unread_notifications'] ?? 0);
            $badge = $unreadCount > 0 ? "<span class=\"badge\">$unreadCount</span>" : '';

            $notificationsText = __('nav.notifications');
            $profileText = __('nav.profile');

            $html .= <<<HTML
                <a href="/notifications">$notificationsText $badge</a>
                <a href="/profile">$userName</a>
HTML;

            if ($user['is_admin']) {
                $adminText = __('nav.admin');
                $html .= "<a href=\"/admin\">$adminText</a>";
            }

            $logoutText = __('nav.logout');
            $html .= "<a href=\"/logout\">$logoutText</a>";
        }

        $html .= <<<HTML
            </nav>
        </div>
    </header>
    <main class="container">
        $body
    </main>
    <input type="hidden" id="csrf-token" value="{$csrfTokenEscaped}">
    <script>
        window.BlurtFeed = {
            emoji: {
                heart: '{$heartEmoji}'
            }
        };
    </script>
    <script src="/app.js"></script>
</body>
</html>
HTML;

        self::html($html);
    }
}
