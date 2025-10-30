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

    public static function success(string $message, array $data = []): void {
        $response = ['success' => true, 'message' => $message];
        if (!empty($data)) {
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
        $messagesText = __('nav.messages');
        $heartEmoji = __('emoji.heart');
        $menuOpenText = __('nav.menu_open');
        $menuCloseText = __('nav.menu_close');

        // Get profile info and settings from lang
        $profilePhoto = __('portrait.photo_url');
        $profileBio = __('site.bio');
        $circleSize = __('portrait.circle_size');
        $portraitHeight = __('portrait.portrait_height');
        $topMargin = __('portrait.top_margin');
        $overflowTop = __('portrait.overflow_top');

        // Build navigation items
        $navItems = '';
        $navItems .= '<a href="/" class="nav-link">' . $feedText . '</a>';
        $navItems .= '<a href="/messages" class="nav-link">' . $messagesText . '</a>';

        if ($user) {
            $identityText = __('nav.identity');
            $logoutText = __('nav.logout');
            $navItems .= '<a href="/identity" class="nav-link">' . $identityText . '</a>';
            $navItems .= '<a href="/logout" class="nav-link">' . $logoutText . '</a>';
        }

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
    <svg width="0" height="0" style="position: absolute;">
        <defs>
            <clipPath id="portrait-clip">
                <!-- Portrait is 180px high from 200x300 source = 120px wide, circle is 120px diameter (60px radius) -->
                <!-- Rectangle: from top (0) to where circle starts (120px) -->
                <rect x="0" y="0" width="120" height="120" />
                <!-- Circle: centered at 120px from top, radius 60px -->
                <circle cx="60" cy="120" r="60" />
            </clipPath>
        </defs>
    </svg>

    <div class="layout">
        <h1 class="site-name">{$siteTitle}</h1>

        <aside class="sidebar">
            <div class="sidebar-content">
                <div class="profile-card" style="margin-top: {$topMargin};">
                    <div class="profile-photo-container" style="width: {$circleSize}; height: {$circleSize};">
                        <img src="{$profilePhoto}" alt="Profile" class="profile-photo" style="height: {$portraitHeight}; width: auto; margin-top: calc({$overflowTop} * -1);">
                    </div>
                    <div class="profile-bio">
                        {$profileBio}
                    </div>
                </div>

                <nav class="main-nav" id="main-nav">
                    {$navItems}
                </nav>

                <button class="nav-toggle" id="nav-toggle">
                    <span class="nav-toggle-text">{$menuOpenText}</span>
                </button>
            </div>
        </aside>

        <main class="main-content">
            {$body}
        </main>
    </div>

    <input type="hidden" id="csrf-token" value="{$csrfTokenEscaped}">
    <script>
        window.BlurtFeed = {
            emoji: {
                heart: '{$heartEmoji}'
            },
            nav: {
                menuOpen: '{$menuOpenText}',
                menuClose: '{$menuCloseText}'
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
