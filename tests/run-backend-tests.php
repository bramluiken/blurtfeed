<?php
/**
 * Web-accessible PHP Test Runner
 * Runs all backend tests and outputs results for browser consumption
 */

// Set content type to plain text
header('Content-Type: text/plain; charset=utf-8');

// Capture all output
ob_start();

echo "🐘 PHP Backend Tests\n";
echo "═══════════════════════════════════════\n\n";

// Change to project root (tests is now in public/tests/)
chdir(__DIR__ . '/../..');

// Run the actual test script
$output = [];
$returnCode = 0;

exec('php public/tests/run-tests.php 2>&1', $output, $returnCode);

// Output the results
foreach ($output as $line) {
    echo $line . "\n";
}

// Add summary line if not already present
if ($returnCode === 0) {
    echo "\n✓ All tests passed\n";
} else {
    echo "\n✗ Some tests failed (exit code: $returnCode)\n";
}

// Flush output
ob_end_flush();
