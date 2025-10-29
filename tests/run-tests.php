<?php
/**
 * BlurtFeed Test Runner
 *
 * Runs all test suites and generates a comprehensive report.
 *
 * Usage:
 *   php tests/run-tests.php                    # Run all tests
 *   php tests/run-tests.php --unit             # Run only unit tests
 *   php tests/run-tests.php --integration      # Run only integration tests
 *   php tests/run-tests.php --verbose          # Show detailed output
 */

$startTime = microtime(true);

// Parse command line arguments
$options = [
    'unit' => in_array('--unit', $argv),
    'integration' => in_array('--integration', $argv),
    'verbose' => in_array('--verbose', $argv),
];

// If no specific suite selected, run all
if (!$options['unit'] && !$options['integration']) {
    $options['unit'] = true;
    $options['integration'] = true;
}

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║              BlurtFeed Test Suite                              ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n\n";

$allResults = [];
$totalPassed = 0;
$totalFailed = 0;

// Unit Tests
if ($options['unit']) {
    echo "┌─ Unit Tests ────────────────────────────────────────────────┐\n";

    $unitTests = [
        'DatabaseTest' => __DIR__ . '/unit/DatabaseTest.php',
        'UserModelTest' => __DIR__ . '/unit/UserModelTest.php',
        'BlurtModelTest' => __DIR__ . '/unit/BlurtModelTest.php',
        'ReplyModelTest' => __DIR__ . '/unit/ReplyModelTest.php',
    ];

    foreach ($unitTests as $testName => $testFile) {
        if (file_exists($testFile)) {
            require_once $testFile;
            $results = $testName::run();

            foreach ($results as $result) {
                $allResults[] = $result;

                if ($result['passed']) {
                    $totalPassed++;
                    $icon = '✓';
                    $color = "\033[32m"; // Green
                } else {
                    $totalFailed++;
                    $icon = '✗';
                    $color = "\033[31m"; // Red
                }

                echo "  $color$icon\033[0m {$result['name']}";

                if ($options['verbose'] || !$result['passed']) {
                    echo "\n    → {$result['message']}";
                }

                echo "\n";
            }
        }
    }

    echo "└─────────────────────────────────────────────────────────────┘\n\n";
}

// Integration Tests
if ($options['integration']) {
    echo "┌─ Integration Tests ─────────────────────────────────────────┐\n";

    $integrationTests = [
        'FeatureIntegrationTest' => __DIR__ . '/integration/FeatureIntegrationTest.php',
        'WebIntegrationTest' => __DIR__ . '/integration/WebIntegrationTest.php',
    ];

    foreach ($integrationTests as $testName => $testFile) {
        if (file_exists($testFile)) {
            require_once $testFile;
            $results = $testName::run();

            foreach ($results as $result) {
                $allResults[] = $result;

                if ($result['passed']) {
                    $totalPassed++;
                    $icon = '✓';
                    $color = "\033[32m"; // Green
                } else {
                    $totalFailed++;
                    $icon = '✗';
                    $color = "\033[31m"; // Red
                }

                echo "  $color$icon\033[0m {$result['name']}";

                if ($options['verbose'] || !$result['passed']) {
                    echo "\n    → {$result['message']}";
                }

                echo "\n";
            }
        }
    }

    echo "└─────────────────────────────────────────────────────────────┘\n\n";
}

// Summary
$endTime = microtime(true);
$duration = round($endTime - $startTime, 2);

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║  Summary                                                       ║\n";
echo "╠════════════════════════════════════════════════════════════════╣\n";
echo "║  Total Tests: " . str_pad($totalPassed + $totalFailed, 3, ' ', STR_PAD_LEFT) . "                                                  ║\n";
echo "║  Passed:      \033[32m" . str_pad($totalPassed, 3, ' ', STR_PAD_LEFT) . "\033[0m                                                  ║\n";
echo "║  Failed:      \033[31m" . str_pad($totalFailed, 3, ' ', STR_PAD_LEFT) . "\033[0m                                                  ║\n";
echo "║  Duration:    {$duration}s                                               ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";

// Exit code
exit($totalFailed > 0 ? 1 : 0);
