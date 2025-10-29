<?php
/**
 * Feature Integration Tests
 * Tests complete feature workflows end-to-end
 */

require_once __DIR__ . '/../bootstrap.php';

use BlurtFeed\Models\Blurt;
use BlurtFeed\Models\Reply;
use BlurtFeed\Models\Reaction;
use BlurtFeed\Core\Database;

class FeatureIntegrationTest {
    public static function run(): array {
        $results = [];

        // Test 1: Complete blurt workflow
        $results[] = self::testCompleteBlurtWorkflow();

        // Test 2: Mention and notification workflow
        $results[] = self::testMentionNotificationWorkflow();

        // Test 3: Reaction workflow
        $results[] = self::testReactionWorkflow();

        // Test 4: Feed generation
        $results[] = self::testFeedGeneration();

        return $results;
    }

    private static function testCompleteBlurtWorkflow(): array {
        try {
            // Create user
            $userId = TestUtils::createTestUser();

            // Create blurt with hashtags
            $blurtId = TestUtils::createTestBlurt($userId, 'Complete test #workflow #integration');

            // Verify blurt exists
            $blurt = Blurt::findById($blurtId);
            TestUtils::assert($blurt !== null, 'Blurt created');

            // Verify hashtags extracted
            $hashtags = Database::fetchAll(
                'SELECT COUNT(*) as cnt FROM post_hashtags WHERE blurt_id = ?',
                [$blurtId]
            );
            TestUtils::assert($hashtags[0]['cnt'] >= 2, 'Hashtags extracted');

            // Edit blurt
            Blurt::update($blurtId, 'Updated #workflow #integration');

            // Verify edit
            $updated = Blurt::findById($blurtId);
            TestUtils::assert(strpos($updated['content'], 'Updated') !== false, 'Blurt updated');

            // Pin blurt
            Blurt::togglePin($blurtId);
            $pinned = Blurt::findById($blurtId);
            TestUtils::assert($pinned['is_pinned'] == true, 'Blurt pinned');

            return [
                'name' => 'Complete blurt workflow',
                'passed' => true,
                'message' => 'Create → Edit → Pin workflow works'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Complete blurt workflow',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testMentionNotificationWorkflow(): array {
        try {
            // Create two users
            $user1 = TestUtils::createTestUser('user1_' . uniqid());
            $user2 = TestUtils::createTestUser('user2_' . uniqid());

            // User1 mentions user2
            $user2Name = Database::fetchOne('SELECT name FROM users WHERE id = ?', [$user2])['name'];
            $blurtId = TestUtils::createTestBlurt($user1, "Hey @$user2Name check this");

            // Verify mention created
            $mentions = Database::fetchAll('SELECT * FROM mentions WHERE blurt_id = ?', [$blurtId]);
            TestUtils::assert(count($mentions) > 0, 'Mention created');

            // Verify notification created
            $notifications = Database::fetchAll(
                'SELECT * FROM notifications WHERE user_id = ? AND type = ?',
                [$user2, 'mention']
            );
            TestUtils::assert(count($notifications) > 0, 'Notification created');

            return [
                'name' => 'Mention and notification workflow',
                'passed' => true,
                'message' => 'Mentions trigger notifications correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Mention and notification workflow',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testReactionWorkflow(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Test reaction');

            // Add reaction
            $reactionId = Reaction::toggle($userId, $blurtId, null, 'heart');
            TestUtils::assert($reactionId > 0, 'Reaction created');

            // Verify count
            $blurt = Blurt::findById($blurtId);
            TestUtils::assertEqual(1, (int)$blurt['reaction_count'], 'Reaction count is 1');

            // Toggle off
            Reaction::toggle($userId, $blurtId, null, 'heart');

            // Verify removed
            $reactions = Database::fetchAll(
                'SELECT * FROM reactions WHERE user_id = ? AND blurt_id = ?',
                [$userId, $blurtId]
            );
            TestUtils::assertEqual(0, count($reactions), 'Reaction removed');

            return [
                'name' => 'Reaction workflow',
                'passed' => true,
                'message' => 'Reaction toggle works correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Reaction workflow',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testFeedGeneration(): array {
        try {
            $userId = TestUtils::createTestUser();

            // Create multiple blurts
            TestUtils::createTestBlurt($userId, 'Feed test 1');
            TestUtils::createTestBlurt($userId, 'Feed test 2');
            TestUtils::createTestBlurt($userId, 'Feed test 3');

            // Get feed
            $feed = Blurt::getFeed(10);
            TestUtils::assert(count($feed) >= 3, 'Feed contains blurts');

            return [
                'name' => 'Feed generation',
                'passed' => true,
                'message' => 'Feed generation works correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Feed generation',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
