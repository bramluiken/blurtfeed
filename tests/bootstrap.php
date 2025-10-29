<?php
/**
 * Test Bootstrap
 *
 * This file is included before running all tests.
 * It sets up the autoloader and loads configuration.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Determine project root (tests can be in /tests or /public/tests)
$testDir = __DIR__;
$projectRoot = dirname(dirname($testDir)); // Go up two levels from tests directory
if (basename(dirname($testDir)) !== 'public') {
    // If not in public/tests, must be in /tests at root
    $projectRoot = dirname($testDir);
}

// Autoloader
spl_autoload_register(function ($class) use ($projectRoot) {
    $prefix = 'BlurtFeed\\';
    $baseDir = $projectRoot . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $parts = explode('\\', $relativeClass);
    if (count($parts) > 1) {
        $parts[0] = strtolower($parts[0]);
    }
    $relativeClass = implode('/', $parts);
    $file = $baseDir . $relativeClass . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Load configuration
$configPath = $projectRoot . '/config.php';
if (!file_exists($configPath)) {
    fwrite(STDERR, "ERROR: config.php not found. Please run the installer first.\n");
    exit(1);
}

$GLOBALS['config'] = require $configPath;

// Initialize database connection
use BlurtFeed\Core\Database;
Database::connect($GLOBALS['config']['database']);

// Test utilities
class TestUtils {
    private static $testDataCreated = [];

    /**
     * Create a test user
     */
    public static function createTestUser(string $name = null, bool $isAdmin = false, bool $verified = true): int {
        $name = $name ?? 'testuser_' . uniqid();
        $email = $name . '@test.example.com';

        if ($isAdmin) {
            $userId = BlurtFeed\Models\User::createAdmin($name, $email);
        } else {
            $userId = BlurtFeed\Models\User::create($name, $email);
        }

        if ($verified && !$isAdmin) { // Admin is auto-verified
            BlurtFeed\Models\User::verifyUser($userId);
        }

        self::$testDataCreated['users'][] = $userId;
        return $userId;
    }

    /**
     * Create a test blurt
     */
    public static function createTestBlurt(int $userId, string $content = null, array $mediaUrls = []): int {
        $content = $content ?? 'Test blurt ' . uniqid();
        $blurtId = BlurtFeed\Models\Blurt::create($userId, $content, $mediaUrls);
        self::$testDataCreated['blurts'][] = $blurtId;
        return $blurtId;
    }

    /**
     * Create a test reply
     */
    public static function createTestReply(int $userId, int $blurtId, string $content = null, bool $isPrivate = false): int {
        $content = $content ?? 'Test reply ' . uniqid();
        $replyId = BlurtFeed\Models\Reply::create($userId, $content, $blurtId, null, $isPrivate, []);
        self::$testDataCreated['replies'][] = $replyId;
        return $replyId;
    }

    /**
     * Assert condition is true
     */
    public static function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new Exception("Assertion failed: $message");
        }
    }

    /**
     * Assert two values are equal
     */
    public static function assertEqual($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            $msg = "Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true);
            if ($message) {
                $msg = "$message - $msg";
            }
            throw new Exception("Assertion failed: $msg");
        }
    }

    /**
     * Clean up test data (optional, use with caution)
     */
    public static function cleanup(): void {
        // Only cleanup data created during tests
        // This is intentionally conservative to avoid deleting real data
        foreach (self::$testDataCreated['replies'] ?? [] as $id) {
            try {
                BlurtFeed\Models\Reply::delete($id);
            } catch (Exception $e) {
                // Ignore errors during cleanup
            }
        }

        foreach (self::$testDataCreated['blurts'] ?? [] as $id) {
            try {
                BlurtFeed\Models\Blurt::delete($id);
            } catch (Exception $e) {
                // Ignore errors during cleanup
            }
        }

        foreach (self::$testDataCreated['users'] ?? [] as $id) {
            try {
                BlurtFeed\Models\User::deleteUser($id);
            } catch (Exception $e) {
                // Ignore errors during cleanup
            }
        }

        self::$testDataCreated = [];
    }
}
