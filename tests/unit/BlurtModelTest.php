<?php
/**
 * Blurt Model Tests
 */

require_once __DIR__ . '/../bootstrap.php';

use BlurtFeed\Models\Blurt;
use BlurtFeed\Core\Database;

class BlurtModelTest {
    public static function run(): array {
        $results = [];

        // Test 1: Blurt creation
        $results[] = self::testBlurtCreation();

        // Test 2: Hashtag extraction
        $results[] = self::testHashtagExtraction();

        // Test 3: Mention extraction
        $results[] = self::testMentionExtraction();

        // Test 4: Edit functionality
        $results[] = self::testBlurtEdit();

        // Test 5: Pin/Unpin
        $results[] = self::testPinToggle();

        return $results;
    }

    private static function testBlurtCreation(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Test blurt content');

            $blurt = Blurt::findById($blurtId);
            TestUtils::assert($blurt !== null, 'Blurt was created');
            TestUtils::assertEqual('Test blurt content', $blurt['content'], 'Content matches');

            return [
                'name' => 'Blurt creation',
                'passed' => true,
                'message' => 'Blurt created successfully'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Blurt creation',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testHashtagExtraction(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Testing #hashtag1 and #hashtag2 extraction');

            $hashtags = Database::fetchAll(
                'SELECT h.tag FROM hashtags h
                 JOIN post_hashtags ph ON ph.hashtag_id = h.id
                 WHERE ph.blurt_id = ?',
                [$blurtId]
            );

            TestUtils::assertEqual(2, count($hashtags), 'Two hashtags extracted');

            return [
                'name' => 'Hashtag extraction',
                'passed' => true,
                'message' => 'Hashtags extracted correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Hashtag extraction',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testMentionExtraction(): array {
        try {
            // Create unique username to avoid duplicate key errors on repeated test runs
            $uniqueName = 'mentiontest_' . uniqid();
            $mentionedUser = TestUtils::createTestUser($uniqueName);
            $authorUser = TestUtils::createTestUser();

            $blurtId = TestUtils::createTestBlurt($authorUser, "Hey @{$uniqueName} check this out");

            $mentions = Database::fetchAll('SELECT * FROM mentions WHERE blurt_id = ?', [$blurtId]);
            TestUtils::assertEqual(1, count($mentions), 'One mention extracted');
            TestUtils::assertEqual($mentionedUser, $mentions[0]['user_id'], 'Correct user mentioned');

            return [
                'name' => 'Mention extraction',
                'passed' => true,
                'message' => 'Mentions extracted and notifications created'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Mention extraction',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testBlurtEdit(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Original content');

            Blurt::update($blurtId, 'Updated content');

            $blurt = Blurt::findById($blurtId);
            TestUtils::assertEqual('Updated content', $blurt['content'], 'Content updated');

            $history = Blurt::getEditHistory($blurtId);
            TestUtils::assertEqual(1, count($history), 'Edit history saved');

            return [
                'name' => 'Blurt edit',
                'passed' => true,
                'message' => 'Blurt edit works with history'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Blurt edit',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testPinToggle(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Pin test');

            $before = Blurt::findById($blurtId);
            Blurt::togglePin($blurtId);
            $after = Blurt::findById($blurtId);

            TestUtils::assert($before['is_pinned'] != $after['is_pinned'], 'Pin state toggled');

            return [
                'name' => 'Pin/Unpin toggle',
                'passed' => true,
                'message' => 'Pin toggle works with boolean conversion'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Pin/Unpin toggle',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
