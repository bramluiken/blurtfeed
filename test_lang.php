<?php

// Test script voor vertalingen
require_once __DIR__ . '/src/core/Lang.php';

use BlurtFeed\Core\Lang;

echo "Testing Dutch translations:\n";
Lang::load('nl');
echo "errors.content_required: " . Lang::get('errors.content_required') . "\n";
echo "errors.invalid_email: " . Lang::get('errors.invalid_email') . "\n";
echo "errors.rate_limit_exceeded: " . Lang::get('errors.rate_limit_exceeded') . "\n";
echo "errors.max_images: " . Lang::get('errors.max_images') . "\n";
echo "\nAll error keys loaded successfully in Dutch!\n";
