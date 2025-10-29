<?php
// Simulate BlurtFeed Installation

echo "=== BlurtFeed Installation Simulation ===\n\n";

// Step 1: Database Configuration
echo "Step 1: Testing database connection...\n";
$config = [
    'host' => 'localhost',
    'port' => 5432,
    'database' => 'blurtfeed',
    'username' => 'blurtfeed_user',
    'password' => 'blurt2025secure'
];

try {
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $config['host'], $config['port'], $config['database']);
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✓ Database connection successful\n\n";
} catch (PDOException $e) {
    die("✗ Database connection failed: " . $e->getMessage() . "\n");
}

// Step 2: Create Schema
echo "Step 2: Creating database schema...\n";
try {
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schema);
    echo "✓ Schema created successfully\n\n";

    // Insert meta
    $stmt = $pdo->prepare("INSERT INTO _meta (key, value) VALUES ('installed', 'true')");
    $stmt->execute();
    echo "✓ Meta data inserted\n\n";
} catch (Exception $e) {
    die("✗ Schema creation failed: " . $e->getMessage() . "\n");
}

// Step 3: Create Admin User
echo "Step 3: Creating admin user...\n";
try {
    $name = "Test Admin";
    $email = "admin@bramluiken.nl";

    // Create admin user as already verified
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, is_admin, is_verified) VALUES (?, ?, true, true) RETURNING id'
    );
    $stmt->execute([$name, $email]);
    $userId = $stmt->fetchColumn();

    echo "✓ Admin user created (ID: $userId)\n";
    echo "  Name: $name\n";
    echo "  Email: $email\n";
    echo "  Admin: Yes\n";
    echo "  Verified: Yes\n\n";

    // Create device token
    $deviceToken = bin2hex(random_bytes(32));
    $userAgent = 'Installation Simulator';

    $stmt = $pdo->prepare(
        'INSERT INTO device_tokens (token, user_id, user_agent) VALUES (?, ?, ?)'
    );
    $stmt->execute([$deviceToken, $userId, $userAgent]);

    echo "✓ Device token created\n";
    echo "  Token: $deviceToken\n\n";

} catch (Exception $e) {
    die("✗ Admin creation failed: " . $e->getMessage() . "\n");
}

// Step 4: Create Config File
echo "Step 4: Creating configuration file...\n";
$configContent = <<<'PHP'
<?php

return [
    'database' => [
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'blurtfeed',
        'username' => 'blurtfeed_user',
        'password' => 'blurt2025secure'
    ],
    'site_name' => 'BlurtFeed',
    'email_from' => 'noreply@bramluiken.nl'
];
PHP;

try {
    file_put_contents(__DIR__ . '/config.php', $configContent);
    echo "✓ Config file created\n\n";
} catch (Exception $e) {
    die("✗ Config creation failed: " . $e->getMessage() . "\n");
}

// Step 5: Test Authentication
echo "Step 5: Testing authentication system...\n";
require_once __DIR__ . '/public/index.php';

echo "\n=== Installation Complete! ===\n\n";
echo "You can now access BlurtFeed at: https://bramluiken.nl\n";
echo "Admin login will be automatic with the device token.\n";
