<?php
/**
 * Database Core Tests
 */

require_once __DIR__ . '/../bootstrap.php';

use BlurtFeed\Core\Database;

class DatabaseTest {
    public static function run(): array {
        $results = [];

        // Test 1: Connection
        $results[] = self::testConnection();

        // Test 2: Query execution
        $results[] = self::testQuery();

        // Test 3: Fetch operations
        $results[] = self::testFetch();

        return $results;
    }

    private static function testConnection(): array {
        try {
            $result = Database::fetchOne('SELECT NOW() as time');
            return [
                'name' => 'Database connection',
                'passed' => isset($result['time']),
                'message' => 'Connected at ' . ($result['time'] ?? 'unknown')
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Database connection',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testQuery(): array {
        try {
            Database::query('SELECT 1');
            return [
                'name' => 'Query execution',
                'passed' => true,
                'message' => 'Queries execute successfully'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Query execution',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testFetch(): array {
        try {
            $one = Database::fetchOne('SELECT 1 as num');
            $all = Database::fetchAll('SELECT 1 as num UNION SELECT 2');

            TestUtils::assertEqual(1, $one['num'], 'fetchOne returns correct value');
            TestUtils::assertEqual(2, count($all), 'fetchAll returns correct count');

            return [
                'name' => 'Fetch operations',
                'passed' => true,
                'message' => 'Fetch methods work correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Fetch operations',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
