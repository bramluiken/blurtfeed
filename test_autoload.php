<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing autoloader...\n";

// Autoloader with debugging
spl_autoload_register(function ($class) {
    $prefix = 'BlurtFeed\\';
    $baseDir = __DIR__ . '/src/';

    echo "Autoloader called for: $class\n";

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        echo "  -> Prefix mismatch\n";
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    echo "  -> Looking for file: $file\n";
    echo "  -> File exists: " . (file_exists($file) ? 'YES' : 'NO') . "\n";

    if (file_exists($file)) {
        require $file;
        echo "  -> Loaded successfully\n";
    }
});

echo "Trying to use BlurtFeed\\Core\\Database...\n";
$exists = class_exists('BlurtFeed\\Core\\Database', true);
echo "Class exists: " . ($exists ? 'YES' : 'NO') . "\n";

if ($exists) {
    echo "Success! Autoloader works.\n";
}
