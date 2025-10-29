# BlurtFeed Test Suite

Comprehensive testing suite for BlurtFeed with unit tests, integration tests, and end-to-end tests.

## Directory Structure

```
tests/
├── bootstrap.php                  # Test autoloader and utilities
├── run-tests.php                  # Main test runner
├── unit/                          # Unit tests for individual components
│   ├── DatabaseTest.php          # Core database functionality
│   ├── UserModelTest.php         # User model and boolean parameters
│   ├── BlurtModelTest.php        # Blurt CRUD, hashtags, mentions
│   └── ReplyModelTest.php        # Reply creation, private replies
├── integration/                   # Integration tests for workflows
│   ├── FeatureIntegrationTest.php # Complete feature workflows
│   └── WebIntegrationTest.php    # Web interface and API endpoints
└── js/                            # JavaScript/Frontend tests (planned)
    └── README.md                  # JS testing roadmap
```

## Running Tests

### Run All Tests
```bash
php tests/run-tests.php
```

### Run Specific Test Suites
```bash
php tests/run-tests.php --unit          # Only unit tests
php tests/run-tests.php --integration   # Only integration tests
```

### Verbose Output
```bash
php tests/run-tests.php --verbose
```

## Test Coverage

### Unit Tests

#### DatabaseTest
- ✓ Database connection
- ✓ Query execution
- ✓ Fetch operations (fetchOne, fetchAll)

#### UserModelTest
- ✓ User creation with boolean parameters
- ✓ User verification
- ✓ Admin promotion
- ✓ Find operations (by ID, by email)

#### BlurtModelTest
- ✓ Blurt creation
- ✓ Hashtag extraction
- ✓ Mention extraction
- ✓ Edit functionality with history
- ✓ Pin/Unpin toggle

#### ReplyModelTest
- ✓ Reply creation with boolean parameter
- ✓ Private reply handling
- ✓ Reply hashtag extraction
- ✓ Reply retrieval

### Integration Tests

#### FeatureIntegrationTest
- ✓ Complete blurt workflow (Create → Edit → Pin)
- ✓ Mention and notification workflow
- ✓ Reaction workflow (toggle on/off)
- ✓ Feed generation

#### WebIntegrationTest
- ✓ Homepage loads
- ✓ Post cards render
- ✓ Hashtag linking
- ✓ Reactions display
- ✓ Individual blurt page
- ✓ Hashtag feed page
- ✓ Static assets (CSS, JS)

## Test Utilities

The `TestUtils` class in `bootstrap.php` provides helper methods:

### Create Test Data
```php
// Create test user
$userId = TestUtils::createTestUser('username', $isAdmin = false, $verified = true);

// Create test blurt
$blurtId = TestUtils::createTestBlurt($userId, 'Content', $mediaUrls = []);

// Create test reply
$replyId = TestUtils::createTestReply($userId, $blurtId, 'Reply content', $isPrivate = false);
```

### Assertions
```php
// Assert condition is true
TestUtils::assert($condition, 'Message');

// Assert values are equal
TestUtils::assertEqual($expected, $actual, 'Optional message');
```

### Cleanup
```php
// Clean up test data (use with caution)
TestUtils::cleanup();
```

## Writing New Tests

### Unit Test Example

Create a new file in `tests/unit/YourTest.php`:

```php
<?php
require_once __DIR__ . '/../bootstrap.php';

class YourTest {
    public static function run(): array {
        $results = [];
        $results[] = self::testSomething();
        return $results;
    }

    private static function testSomething(): array {
        try {
            // Your test code
            TestUtils::assert(true, 'It works');

            return [
                'name' => 'Test name',
                'passed' => true,
                'message' => 'Success message'
            ];
        } catch (Exception $e) {
            return [
                'name' => 'Test name',
                'passed' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
```

Then add it to `run-tests.php` in the appropriate section.

## CI/CD Integration

The test runner exits with code `0` on success and `1` on failure, making it suitable for CI/CD pipelines:

```bash
php tests/run-tests.php && echo "All tests passed" || echo "Tests failed"
```

## Requirements

- PHP 8.2+
- PostgreSQL 14+
- Config file must exist (`config.php`)
- Database must be initialized with schema

## Key Test Focus Areas

These tests specifically verify:

1. **Boolean Parameter Handling** - All PostgreSQL boolean fields use correct 't'/'f' format
2. **Hashtag Extraction** - Regex patterns correctly extract hashtags from content
3. **Mention System** - Usernames are correctly identified and notifications created
4. **Edit Workflows** - History tracking and content updates work correctly
5. **Feed Generation** - Queries efficiently generate feeds with counters
6. **Web Rendering** - Full pages render with correct HTML structure

## Maintenance

- Keep test data isolated using `TestUtils` helpers
- Always use transactions when possible for cleanup
- Tests should be idempotent (can run multiple times)
- Avoid testing production data
- Mock external services (email, etc.)

## Future Enhancements

- [ ] Add JavaScript unit tests with Jest/Vitest
- [ ] Add E2E tests with Playwright/Cypress
- [ ] Add performance benchmarks
- [ ] Add code coverage reporting
- [ ] Add mutation testing
- [ ] Add API contract testing
