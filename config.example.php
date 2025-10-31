<?php

// BlurtFeed Configuration
// Copy this file to config.php and update with your settings

return [
    // Database configuration
    'database' => [
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'blurtfeed',
        'username' => 'your_username',
        'password' => 'your_password'
    ],

    // Site settings
    'site_name' => 'BlurtFeed',

    // Security settings
    'csrf_secret' => '', // Leave empty to auto-generate (recommended: use bin2hex(random_bytes(32)))

    // Email settings
    'email_from' => 'noreply@blurtfeed.local',
    'smtp_host' => '', // Optional: Leave empty to use PHP mail()
    'smtp_port' => 587,
    'smtp_username' => '',
    'smtp_password' => '',

    // Upload settings
    'max_upload_size' => 5242880, // 5MB in bytes
    'max_uploads_per_post' => 4,
    'allowed_image_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],

    // Rate limiting
    'rate_limit_posts' => 10, // Max posts per window
    'rate_limit_window' => 600, // Window in seconds (10 minutes)
    'rate_limit_replies' => 20, // Max replies per window
    'rate_limit_login' => 5, // Max login attempts per window

    // Content limits
    'max_blurt_length' => 5000,
    'max_reply_length' => 2000,

    // Edit window
    'edit_window_minutes' => 15,

    // Timezone
    'timezone' => 'UTC',

    // Debug mode
    'debug' => false // Set to true to enable debug mode (shows errors, enables JS console logging)
];
