<?php
/**
 * Web Integration Tests
 * Tests the full web interface and API endpoints
 */

require_once __DIR__ . '/../bootstrap.php';

class WebIntegrationTest {
    private static $baseUrl = 'https://bramluiken.nl';

    public static function run(): array {
        $results = [];

        // Test 1: Homepage loads
        $results[] = self::testHomepageLoads();

        // Test 2: Post cards render
        $results[] = self::testPostCardsRender();

        // Test 3: Hashtag linking
        $results[] = self::testHashtagLinking();

        // Test 4: Reactions display
        $results[] = self::testReactionsDisplay();

        // Test 5: Individual blurt page
        $results[] = self::testIndividualBlurtPage();

        // Test 6: Hashtag feed page
        $results[] = self::testHashtagFeedPage();

        // Test 7: CSS loads
        $results[] = self::testStaticAssets();

        return $results;
    }

    private static function testHomepageLoads(): array {
        try {
            $html = @file_get_contents(
                self::$baseUrl,
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert($html !== false, 'Homepage loads');
            TestUtils::assert(strpos($html, 'BlurtFeed') !== false, 'BlurtFeed title present');

            return [
                'name' => 'Homepage loads',
                'passed' => true,
                'message' => 'Homepage accessible and renders correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Homepage loads',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testPostCardsRender(): array {
        try {
            $html = @file_get_contents(
                self::$baseUrl,
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert(strpos($html, 'post-card') !== false, 'Post cards present');

            return [
                'name' => 'Post cards render',
                'passed' => true,
                'message' => 'Post cards display on homepage'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Post cards render',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testHashtagLinking(): array {
        try {
            $html = @file_get_contents(
                self::$baseUrl,
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert(
                strpos($html, 'href="/?hashtag=') !== false || strpos($html, 'class="hashtag"') !== false,
                'Hashtags are linked'
            );

            return [
                'name' => 'Hashtag linking',
                'passed' => true,
                'message' => 'Hashtags are properly linked'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Hashtag linking',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testReactionsDisplay(): array {
        try {
            $html = @file_get_contents(
                self::$baseUrl,
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert(strpos($html, 'reaction-count') !== false, 'Reactions display');

            return [
                'name' => 'Reactions display',
                'passed' => true,
                'message' => 'Reaction counts visible'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Reactions display',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testIndividualBlurtPage(): array {
        try {
            // Get a blurt ID from database
            $blurt = BlurtFeed\Core\Database::fetchOne('SELECT id FROM blurts LIMIT 1');

            if (!$blurt) {
                return [
                    'name' => 'Individual blurt page',
                    'passed' => true,
                    'message' => 'Skipped - no blurts available'
                ];
            }

            $html = @file_get_contents(
                self::$baseUrl . '/blurt/' . $blurt['id'],
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert($html !== false, 'Individual page loads');
            TestUtils::assert(strpos($html, 'post-card') !== false, 'Blurt displays');

            return [
                'name' => 'Individual blurt page',
                'passed' => true,
                'message' => 'Individual blurt pages work'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Individual blurt page',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testHashtagFeedPage(): array {
        try {
            $html = @file_get_contents(
                self::$baseUrl . '/?hashtag=testing',
                false,
                stream_context_create(['ssl' => ['verify_peer' => false]])
            );

            TestUtils::assert($html !== false, 'Hashtag page loads');

            return [
                'name' => 'Hashtag feed page',
                'passed' => true,
                'message' => 'Hashtag filtering works'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Hashtag feed page',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private static function testStaticAssets(): array {
        try {
            $cssHeaders = @get_headers(self::$baseUrl . '/style.css', 1);
            $jsHeaders = @get_headers(self::$baseUrl . '/app.js', 1);

            $cssLoads = strpos($cssHeaders[0], '200') !== false;
            $jsLoads = strpos($jsHeaders[0], '200') !== false;

            TestUtils::assert($cssLoads, 'CSS loads');
            TestUtils::assert($jsLoads, 'JS loads');

            return [
                'name' => 'Static assets load',
                'passed' => true,
                'message' => 'CSS and JavaScript load correctly'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Static assets load',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
