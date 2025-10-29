<?php
/**
 * Reply Model Tests
 */

require_once __DIR__ . '/../bootstrap.php';

use BlurtFeed\Models\Reply;
use BlurtFeed\Core\Database;

class ReplyModelTest {
    public static function run(): array {
        $results = [];

        // Test 1: Reply creation with boolean parameter
        $results[] = self::testReplyCreation();

        // Test 2: Private reply handling
        $results[] = self::testPrivateReply();

        // Test 3: Reply hashtags
        $results[] = self::testReplyHashtags();

        // Test 4: Reply retrieval
        $results[] = self::testReplyRetrieval();

        return $results;
    }

    private static function testReplyCreation(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Original blurt');

            $replyId = TestUtils::createTestReply($userId, $blurtId, 'Test reply', false);

            $reply = Reply::findById($replyId);
            TestUtils::assert($reply !== null, 'Reply was created');
            TestUtils::assertEqual(false, $reply['is_private'], 'Reply is public');

            return [
                'name' => 'Reply creation with boolean parameter',
                'passed' => true,
                'message' => 'Reply created with correct is_private value'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Reply creation with boolean parameter',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testPrivateReply(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Original blurt');

            $replyId = TestUtils::createTestReply($userId, $blurtId, 'Private reply', true);

            $reply = Reply::findById($replyId);
            TestUtils::assertEqual(true, $reply['is_private'], 'Reply is private');

            return [
                'name' => 'Private reply handling',
                'passed' => true,
                'message' => 'Private replies work correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Private reply handling',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testReplyHashtags(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Original blurt');

            $replyId = TestUtils::createTestReply($userId, $blurtId, 'Reply with #testhashtag');

            $hashtags = Database::fetchAll(
                'SELECT h.tag FROM hashtags h
                 JOIN post_hashtags ph ON ph.hashtag_id = h.id
                 WHERE ph.reply_id = ?',
                [$replyId]
            );

            TestUtils::assert(count($hashtags) > 0, 'Hashtags extracted from reply');

            return [
                'name' => 'Reply hashtag extraction',
                'passed' => true,
                'message' => 'Reply hashtags extracted correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Reply hashtag extraction',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testReplyRetrieval(): array {
        try {
            $userId = TestUtils::createTestUser();
            $blurtId = TestUtils::createTestBlurt($userId, 'Original blurt');

            TestUtils::createTestReply($userId, $blurtId, 'Reply 1');
            TestUtils::createTestReply($userId, $blurtId, 'Reply 2');

            $replies = Reply::getByBlurtId($blurtId);
            TestUtils::assert(count($replies) >= 2, 'Multiple replies retrieved');

            return [
                'name' => 'Reply retrieval',
                'passed' => true,
                'message' => 'Reply retrieval works correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Reply retrieval',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
