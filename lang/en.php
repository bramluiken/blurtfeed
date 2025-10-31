<?php

/**
 * English language file for BlurtFeed
 *
 * All UI text and emojis can be customized here.
 * Use double quotes for emojis so they display correctly.
 */

return [
    // ========================================
    // EMOJIS
    // ========================================
    'emoji' => [
        'heart' => '❤️',
        // Add more emojis here as needed
    ],

    // ========================================
    // NAVIGATION
    // ========================================
    'nav' => [
        'feed' => 'Feed',
        'messages' => 'Messages',
        'notifications' => 'Notifications',
        'identity' => 'Identity',
        'admin' => 'Admin',
        'logout' => 'Logout',
        'menu_open' => 'Menu',
        'menu_close' => 'Close menu',
    ],

    // ========================================
    // SITE INFORMATION
    // ========================================
    'site' => [
        'bio' => 'Welcome to BlurtFeed. A place for short messages and conversations.',
    ],

    // ========================================
    // PORTRAIT SETTINGS
    // ========================================
    'portrait' => [
        'photo_url' => '/uploads/default_portrait.webp',  // Three-quarter portrait URL
        'photo_width' => '1024',             // Actual width of the photo in pixels
        'photo_height' => '1536',            // Actual height of the photo in pixels
        'avatar_size' => '120',             // Circle size in pixels (rest is auto-calculated)
    ],

    // ========================================
    // PAGE TITLES
    // ========================================
    'page' => [
        'feed' => 'Feed',
        'blurt' => 'Blurt',
        'notifications' => 'Notifications',
        'messages' => 'Messages',
        'identity' => 'Identity',
        'admin' => 'Admin',
        'site_name' => 'BlurtFeed',
    ],

    // ========================================
    // GENERAL UI ELEMENTS
    // ========================================
    'ui' => [
        // Site header
        'site_title' => 'BlurtFeed',

        // Buttons
        'edit' => 'Edit',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'pin' => 'Pin',
        'unpin' => 'Unpin',
        'reply' => 'Reply',
        'post' => 'Post',
        'post_blurt' => 'Post Blurt',
        'send' => 'Send Verification Link',
        'view' => 'View',

        // Sections
        'new_blurt' => 'New Blurt',
        'your_posts' => 'Your Posts',
        'admin_panel' => 'Admin Panel',

        // Forms
        'label_name' => 'Name',
        'label_email' => 'Email',
        'label_upload' => 'Upload Images (optional)',

        // Placeholders
        'placeholder_blurt' => "What's on your mind?",
        'placeholder_reply' => 'Write a reply...',

        // Status badges
        'badge_verified' => 'Verified',
        'badge_unverified' => 'Unverified',
        'badge_admin' => 'Admin',
        'badge_edited' => '(edited)',

        // Empty states
        'no_notifications' => 'No notifications yet',

        // Reply counts (use :count as placeholder)
        'reply_single' => '1 reply',
        'reply_plural' => ':count replies',
        'show_more_replies' => 'Show :count more replies',

        // Admin section
        'admin_verify_title' => 'Verify Email for New Device',
        'admin_verify_description' => 'Send a verification link to access your account from another device.',

        // Messages (Private Messages)
        'send_private_message' => 'Send Private Message',
        'send_message' => 'Send Message',
        'message_placeholder' => 'Write your message...',
        'no_messages' => 'No messages yet',

        // Identity
        'save_identity' => 'Save',
        'email_change_warning' => 'If you change your email address, you will receive a verification link at your new address and will be logged out.',
    ],

    // ========================================
    // NOTIFICATIONS
    // ========================================
    'notification' => [
        'title' => 'Notifications',
        'type_reply' => 'replied to your post',
        'type_mention' => 'mentioned you',
        'type_reaction' => 'reacted to your post',
        'type_message' => 'sent you a private message',
        'type_generic' => 'interacted with your content',
        'unknown_user' => 'Unknown',
    ],

    // ========================================
    // TIMESTAMPS (relative time)
    // ========================================
    'time' => [
        'just_now' => 'just now',
        'minute_ago' => ':count minute ago',
        'minutes_ago' => ':count minutes ago',
        'hour_ago' => ':count hour ago',
        'hours_ago' => ':count hours ago',
        'day_ago' => ':count day ago',
        'days_ago' => ':count days ago',
    ],

    // ========================================
    // HASHTAG FEED
    // ========================================
    'hashtag' => [
        'title_prefix' => '#', // For '#tag' display
    ],

    // ========================================
    // ERROR MESSAGES
    // ========================================
    'errors' => [
        'content_required' => 'Content is required',
        'content_too_long' => 'Content is too long (max :max characters)',
        'content_too_long_blurt' => 'Content is too long (max 5000 characters)',
        'content_too_long_reply' => 'Content is too long (max 2000 characters)',
        'rate_limit_exceeded' => 'Rate limit exceeded. Please wait before posting again.',
        'name_email_required' => 'Name and email are required',
        'invalid_email' => 'Invalid email address',
        'max_images' => 'Maximum 4 images allowed',
        'invalid_csrf' => 'Invalid security token',
        'invalid_token' => 'Invalid authentication token',
        'login_required' => 'You must be logged in',
        'upload_error' => 'Upload error',
        'file_too_large' => 'File is too large',
        'invalid_file_type' => 'Invalid file type',
        'generic_error' => 'An error occurred. Please try again.',
        'network_error' => 'Connection error. Check your internet connection.',
        'server_error' => 'Server error. Please try again later.',
    ],
];
