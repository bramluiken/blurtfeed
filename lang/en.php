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
        'notifications' => 'Notifications',
        'profile' => 'Profile',
        'admin' => 'Admin',
        'logout' => 'Logout',
    ],

    // ========================================
    // PAGE TITLES
    // ========================================
    'page' => [
        'feed' => 'Feed',
        'blurt' => 'Blurt',
        'notifications' => 'Notifications',
        'profile' => 'Profile',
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

        // Profile
        'email_label' => 'Email: ',
        'status_label' => 'Status: ',
        'status_verified' => 'Verified',
        'status_unverified' => 'Unverified',

        // Admin section
        'admin_verify_title' => 'Verify Email for New Device',
        'admin_verify_description' => 'Send a verification link to access your account from another device.',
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
];
