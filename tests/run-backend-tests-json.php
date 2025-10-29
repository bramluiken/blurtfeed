<?php
/**
 * Web-accessible PHP Test Runner - JSON Output
 * Runs all backend tests and outputs results in JSON format
 */

// Set content type to JSON
header('Content-Type: application/json; charset=utf-8');

// Change to project root (tests is now in public/tests/)
chdir(__DIR__ . '/../..');

// Run the actual test script
$output = [];
$returnCode = 0;

exec('php public/tests/run-tests.php 2>&1', $output, $returnCode);

// Strip ANSI color codes from output
$cleanOutput = array_map(function($line) {
    return preg_replace('/\x1B\[[0-9;]*[mK]/', '', $line);
}, $output);

// Parse the output to extract test results
$results = [
    'success' => $returnCode === 0,
    'exitCode' => $returnCode,
    'suites' => [],
    'summary' => [
        'total' => 0,
        'passed' => 0,
        'failed' => 0
    ]
];

$currentSuite = null;

foreach ($cleanOutput as $line) {
    // Detect suite headers
    if (preg_match('/^┌─\s*(.+?)\s*─+┐/', $line, $matches)) {
        // Save previous suite if exists
        if ($currentSuite !== null && count($currentSuite['tests']) > 0) {
            $results['suites'][] = $currentSuite;
        }

        $currentSuite = [
            'name' => trim($matches[1]),
            'tests' => []
        ];
    }

    // Detect test results - lines with checkmarks or X marks
    // Format: "  ✓ Test name" or "  ✗ Test name"
    $trimmed = trim($line);
    if (strlen($trimmed) > 2 && (strpos($trimmed, '✓') === 0 || strpos($trimmed, '✗') === 0)) {
        $passed = (strpos($trimmed, '✓') === 0);
        $testName = trim(substr($trimmed, strlen('✓')));  // Remove checkmark/X and trim

        if ($currentSuite !== null) {
            $currentSuite['tests'][] = [
                'name' => $testName,
                'passed' => $passed
            ];
        }
    }

    // Detect suite end
    if (preg_match('/^└─+┘/', $line) && $currentSuite !== null && count($currentSuite['tests']) > 0) {
        $results['suites'][] = $currentSuite;
        $currentSuite = null;
    }

    // Capture errors
    if (preg_match('/^ERROR:/', $line)) {
        $results['error'] = trim($line);
    }
}

// Save last suite if exists
if ($currentSuite !== null && count($currentSuite['tests']) > 0) {
    $results['suites'][] = $currentSuite;
}

// Calculate summary from suites (don't double-count)
$results['summary'] = [
    'total' => 0,
    'passed' => 0,
    'failed' => 0
];

foreach ($results['suites'] as $suite) {
    foreach ($suite['tests'] as $test) {
        $results['summary']['total']++;
        if ($test['passed']) {
            $results['summary']['passed']++;
        } else {
            $results['summary']['failed']++;
        }
    }
}

// If we have an error and no tests ran, mark as failed
if (isset($results['error']) && $results['summary']['total'] === 0) {
    $results['summary']['failed'] = 1;
    $results['summary']['total'] = 1;
}

echo json_encode($results, JSON_PRETTY_PRINT);
