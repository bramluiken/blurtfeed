<?php
/**
 * User Model Tests
 */

require_once __DIR__ . '/../bootstrap.php';

use BlurtFeed\Models\User;

class UserModelTest {
    public static function run(): array {
        $results = [];

        // Test 1: Create user with proper boolean handling
        $results[] = self::testUserCreation();

        // Test 2: User verification
        $results[] = self::testUserVerification();

        // Test 3: Admin promotion
        $results[] = self::testAdminPromotion();

        // Test 4: Find operations
        $results[] = self::testFindOperations();

        return $results;
    }

    private static function testUserCreation(): array {
        try {
            $userId = TestUtils::createTestUser('testuser_' . uniqid(), false, false);
            $user = User::findById($userId);

            TestUtils::assert($user !== null, 'User was created');
            TestUtils::assertEqual(false, $user['is_admin'], 'User is not admin');
            TestUtils::assertEqual(false, $user['is_verified'], 'User is not verified');

            return [
                'name' => 'User creation with boolean parameters',
                'passed' => true,
                'message' => 'User created with correct boolean values'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'User creation with boolean parameters',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testUserVerification(): array {
        try {
            $userId = TestUtils::createTestUser('testuser_' . uniqid(), false, false);
            User::verifyUser($userId);
            $user = User::findById($userId);

            TestUtils::assertEqual(true, $user['is_verified'], 'User is verified');

            return [
                'name' => 'User verification',
                'passed' => true,
                'message' => 'User verification works correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'User verification',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testAdminPromotion(): array {
        try {
            $userId = TestUtils::createTestUser('testuser_' . uniqid(), false, true);
            User::makeAdmin($userId);
            $user = User::findById($userId);

            TestUtils::assertEqual(true, $user['is_admin'], 'User is admin');

            return [
                'name' => 'Admin promotion',
                'passed' => true,
                'message' => 'Admin promotion works correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Admin promotion',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testFindOperations(): array {
        try {
            $email = 'findtest_' . uniqid() . '@test.com';
            $userId = User::create('findtest', $email, false);

            $userById = User::findById($userId);
            $userByEmail = User::findByEmail($email);

            TestUtils::assert($userById !== null, 'Found user by ID');
            TestUtils::assert($userByEmail !== null, 'Found user by email');
            TestUtils::assertEqual($userId, $userByEmail['id'], 'Same user found by both methods');

            return [
                'name' => 'User find operations',
                'passed' => true,
                'message' => 'Find operations work correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'User find operations',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
