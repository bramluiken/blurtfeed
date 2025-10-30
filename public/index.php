<?php

// BlurtFeed - Main Entry Point

// Check if installed
if (!file_exists(__DIR__ . '/../config.php')) {
    header('Location: /install.php');
    exit;
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'BlurtFeed\\';
    $baseDir = __DIR__ . '/../src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    // Convert to lowercase for directory names (case-insensitive)
    $parts = explode('\\', $relativeClass);
    if (count($parts) > 1) {
        $parts[0] = strtolower($parts[0]); // Lowercase the directory part
    }
    $relativeClass = implode('/', $parts);
    $file = $baseDir . $relativeClass . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Load config
$config = require __DIR__ . '/../config.php';

// Initialize database
BlurtFeed\Core\Database::connect($config['database']);

// Set security headers
BlurtFeed\Core\Security::setSecurityHeaders();

// Initialize auth
BlurtFeed\Core\Auth::init();

// Load translations (require Lang.php first to ensure __() function is available)
require_once __DIR__ . '/../src/core/Lang.php';
BlurtFeed\Core\Lang::load('nl');

// Run periodic cleanup (1% of requests)
BlurtFeed\Core\Auth::runPeriodicCleanup();

// Handle email authentication (unified verification and login)
if (isset($_GET['auth'])) {
    BlurtFeed\Handlers\AuthHandler::emailAuth();
}

// Backward compatibility: old verification links
if (isset($_GET['verify'])) {
    BlurtFeed\Handlers\AuthHandler::verify();
}

// Backward compatibility: old magic links
if (isset($_GET['magic'])) {
    BlurtFeed\Handlers\AuthHandler::emailAuth();
}

// Create router
$router = new BlurtFeed\Core\Router();

// Public routes
$router->get('/', function() {
    // Main feed
    $blurts = BlurtFeed\Models\Blurt::getFeed(20);

    $unreadNotifications = 0;
    if (BlurtFeed\Core\Auth::isAuthenticated()) {
        $unreadNotifications = BlurtFeed\Components\Notification::getUnreadCount(BlurtFeed\Core\Auth::userId());
    }

    $feedHtml = BlurtFeed\Components\Feed::render($blurts);

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.feed'), $feedHtml, [
        'unread_notifications' => $unreadNotifications
    ]);
});

$router->get('/blurt/{id}', function($id) {
    // Individual blurt page
    $blurt = BlurtFeed\Models\Blurt::findById($id);

    if (!$blurt) {
        http_response_code(404);
        echo "Blurt not found";
        exit;
    }

    $unreadNotifications = 0;
    if (BlurtFeed\Core\Auth::isAuthenticated()) {
        $unreadNotifications = BlurtFeed\Components\Notification::getUnreadCount(BlurtFeed\Core\Auth::userId());
    }

    // Render single blurt
    $blurtHtml = BlurtFeed\Components\Feed::render([$blurt]);

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.blurt'), $blurtHtml, [
        'unread_notifications' => $unreadNotifications
    ]);
});

$router->get('/logout', function() {
    BlurtFeed\Handlers\AuthHandler::logout();
});

$router->get('/notifications', function() {
    if (!BlurtFeed\Core\Auth::isAuthenticated()) {
        BlurtFeed\Core\Response::redirect('/');
    }

    $notifications = BlurtFeed\Components\Notification::getNotifications(BlurtFeed\Core\Auth::userId());

    $html = '<div class="notifications-page"><h2>' . BlurtFeed\Core\Lang::get('notification.title') . '</h2>';

    if (empty($notifications)) {
        $html .= '<p class="empty-state">' . BlurtFeed\Core\Lang::get('ui.no_notifications') . '</p>';
    } else {
        foreach ($notifications as $notification) {
            $html .= BlurtFeed\Components\Notification::render($notification);
        }
    }

    $html .= '</div>';

    $unreadNotifications = BlurtFeed\Components\Notification::getUnreadCount(BlurtFeed\Core\Auth::userId());

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.notifications'), $html, [
        'unread_notifications' => $unreadNotifications
    ]);
});

$router->get('/messages', function() {
    $isAuthenticated = BlurtFeed\Core\Auth::isAuthenticated();
    $user = $isAuthenticated ? BlurtFeed\Core\Auth::user() : null;

    $html = '<div class="messages-page">';
    $html .= '<h2>' . BlurtFeed\Core\Lang::get('ui.messages_title') . '</h2>';

    // Compose form (show identity fields for guests)
    $html .= '<div class="compose-section">';
    $html .= '<h3>' . BlurtFeed\Core\Lang::get('ui.new_message') . '</h3>';
    $html .= BlurtFeed\Components\ComposeForm::render([
        'action' => '/api/reply/create',
        'placeholder' => BlurtFeed\Core\Lang::get('ui.message_placeholder'),
        'submit_label' => BlurtFeed\Core\Lang::get('ui.send_message'),
        'show_identity_fields' => !$isAuthenticated,
        'max_length' => 2000,
        'allow_media' => true,
        'is_private' => true
    ]);
    $html .= '</div>';

    // Messages list (only for authenticated users)
    if ($isAuthenticated) {
        $messages = BlurtFeed\Models\Reply::getPrivateMessages($user['id']);

        if (empty($messages)) {
            $html .= '<p class="empty-state">' . BlurtFeed\Core\Lang::get('ui.no_messages') . '</p>';
        } else {
            $html .= '<div class="messages-list">';
            foreach ($messages as $message) {
                $html .= BlurtFeed\Components\PostCard::render($message, [
                    'type' => 'reply',
                    'show_actions' => true
                ]);
            }
            $html .= '</div>';
        }
    }

    $html .= '</div>';

    $unreadNotifications = $isAuthenticated ? BlurtFeed\Components\Notification::getUnreadCount($user['id']) : 0;

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.messages'), $html, [
        'unread_notifications' => $unreadNotifications
    ]);
});

$router->get('/profile', function() {
    if (!BlurtFeed\Core\Auth::isAuthenticated()) {
        BlurtFeed\Core\Response::redirect('/');
    }

    $user = BlurtFeed\Core\Auth::user();
    $posts = BlurtFeed\Models\User::getUserPosts($user['id']);
    $deviceTokens = BlurtFeed\Models\User::getDeviceTokens($user['id']);

    $nameClass = $user['is_admin'] ? 'admin-name' : '';

    $html = '<div class="profile-page">';
    $html .= '<h2 class="' . $nameClass . '">' . BlurtFeed\Core\Security::escapeHtml($user['name']) . '</h2>';
    $html .= '<p>' . BlurtFeed\Core\Lang::get('ui.email_label') . BlurtFeed\Core\Security::escapeHtml($user['email']) . '</p>';
    $html .= '<h3>' . BlurtFeed\Core\Lang::get('ui.your_posts') . '</h3>';

    foreach ($posts as $post) {
        $type = $post['type'] ?? 'blurt';
        $html .= BlurtFeed\Components\PostCard::render($post, ['type' => $type]);
    }

    $html .= '</div>';

    $unreadNotifications = BlurtFeed\Components\Notification::getUnreadCount(BlurtFeed\Core\Auth::userId());

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.profile'), $html, [
        'unread_notifications' => $unreadNotifications
    ]);
});

$router->get('/admin', function() {
    // If already logged in, redirect to home (this page is only for requesting verification from a new device)
    if (BlurtFeed\Core\Auth::isAuthenticated()) {
        BlurtFeed\Core\Response::redirect('/');
    }

    $html = '<div class="admin-page">';
    $html .= '<h2>' . BlurtFeed\Core\Lang::get('ui.admin_panel') . '</h2>';

    $html .= '<div class="admin-email-box">';
    $html .= '<h3>' . BlurtFeed\Core\Lang::get('ui.admin_verify_title') . '</h3>';
    $html .= '<p>' . BlurtFeed\Core\Lang::get('ui.admin_verify_description') . '</p>';
    $html .= '<form id="admin-email-form">';
    $html .= '<input type="hidden" name="csrf_token" value="' . BlurtFeed\Core\Auth::getCsrfToken() . '">';
    $html .= '<input type="email" name="email" placeholder="admin@example.com" required>';
    $html .= '<button type="submit">' . BlurtFeed\Core\Lang::get('ui.send') . '</button>';
    $html .= '</form>';
    $html .= '</div>';

    $html .= '</div>';

    BlurtFeed\Core\Response::render(BlurtFeed\Core\Lang::get('page.admin'), $html, [
        'unread_notifications' => 0
    ]);
});

// API routes - Blurt
$router->post('/api/blurt/create', function() {
    BlurtFeed\Handlers\BlurtHandler::create();
});

$router->post('/api/blurt/update', function() {
    BlurtFeed\Handlers\BlurtHandler::update();
});

$router->post('/api/blurt/delete', function() {
    BlurtFeed\Handlers\BlurtHandler::delete();
});

$router->post('/api/blurt/pin', function() {
    BlurtFeed\Handlers\BlurtHandler::togglePin();
});

$router->get('/api/blurt/history', function() {
    BlurtFeed\Handlers\BlurtHandler::getEditHistory();
});

// API routes - Reply
$router->post('/api/reply/create', function() {
    BlurtFeed\Handlers\ReplyHandler::create();
});

$router->post('/api/reply/update', function() {
    BlurtFeed\Handlers\ReplyHandler::update();
});

$router->post('/api/reply/delete', function() {
    BlurtFeed\Handlers\ReplyHandler::delete();
});

$router->get('/api/reply/list', function() {
    BlurtFeed\Handlers\ReplyHandler::getByBlurt();
});

$router->get('/api/reply/history', function() {
    BlurtFeed\Handlers\ReplyHandler::getEditHistory();
});

// API routes - Admin
$router->post('/api/admin/send-verification', function() {
    if (!BlurtFeed\Core\Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
        BlurtFeed\Core\Response::error('Invalid CSRF token', 403);
    }

    $email = trim($_POST['email'] ?? '');
    if (empty($email)) {
        BlurtFeed\Core\Response::error('Email is required');
    }

    // Check if this email belongs to an admin user
    $user = BlurtFeed\Core\Database::fetchOne(
        'SELECT id, is_admin FROM users WHERE email = ?',
        [$email]
    );

    if (!$user || !$user['is_admin']) {
        BlurtFeed\Core\Response::error('This email is not registered as an admin', 403);
    }

    BlurtFeed\Core\Auth::sendEmailAuth($email);
    BlurtFeed\Core\Response::success('Verification link sent to ' . $email);
});

// API routes - Auth & Reactions
$router->post('/api/react', function() {
    BlurtFeed\Handlers\AuthHandler::react();
});

$router->get('/api/notifications', function() {
    BlurtFeed\Handlers\AuthHandler::getNotifications();
});

$router->post('/api/notifications/read', function() {
    BlurtFeed\Handlers\AuthHandler::markNotificationRead();
});

$router->post('/api/notifications/read-all', function() {
    BlurtFeed\Handlers\AuthHandler::markAllNotificationsRead();
});

// Server-Sent Events stream - DISABLED
// SSE blocks PHP workers for extended periods, causing 504 errors
// The frontend automatically falls back to polling (see app.js line 323)
/*
$router->get('/stream', function() {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no'); // Disable nginx buffering

    // Set timeout to prevent worker starvation - max 5 minutes
    $startTime = time();
    $maxDuration = 300; // 5 minutes

    // Keep connection alive and send updates
    // This is a simple implementation - in production you'd use a proper message queue
    while (true) {
        // Check if we've exceeded max duration
        if (time() - $startTime > $maxDuration) {
            break;
        }

        // Check if client disconnected
        if (connection_aborted()) {
            break;
        }

        // Send a ping every 30 seconds to keep connection alive
        echo "event: ping\n";
        echo "data: " . json_encode(['time' => time()]) . "\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();

        sleep(30);
    }
});
*/

// Dispatch
try {
    $router->dispatch();
} catch (Exception $e) {
    BlurtFeed\Core\Response::serverError($e->getMessage());
}
