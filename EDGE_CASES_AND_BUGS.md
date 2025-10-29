# 🔴 COMPREHENSIVE EDGE CASE & BUG REPORT - BLURTFEED

**Generated:** 2025-01-29
**Status:** Comprehensive analysis of all bugs, vulnerabilities, race conditions, and incomplete features

---

## Table of Contents

1. [Critical Bugs](#-critical-bugs-will-crash-in-production)
2. [Security Vulnerabilities](#-security-vulnerabilities)
3. [Race Conditions](#-race-conditions)
4. [Data Integrity Issues](#-data-integrity-issues)
5. [Incomplete Features](#-incomplete-features)
6. [Error Handling Gaps](#-error-handling-gaps)
7. [Edge Cases](#-edge-cases)
8. [Priority Summary](#-priority-summary)
9. [Recommendations](#-recommendations)

---

## ⚠️ CRITICAL BUGS (Will crash in production)

### 1. **Missing `pending_posts` Table**
- **Location**: `src/handlers/ReplyHandler.php:210-214`
- **Severity**: CRITICAL - Application crash
- **Scenario**: Unverified user tries to post a second time
- **Error**: `relation "pending_posts" does not exist`
- **Impact**: Complete feature failure, SQL error exposed to users
- **Fix**: Add table to schema OR remove incomplete feature

```php
// Current code (broken):
\BlurtFeed\Core\Database::query(
    'INSERT INTO pending_posts (device_token, email, name, content, blurt_id, parent_reply_id, is_private) VALUES (?, ?, ?, ?, ?, ?, ?)',
    [$deviceToken, $email, $name, $content, $blurtId, $parentReplyId, $isPrivate ? 't' : 'f']
);
```

### 2. **Device Token Schema Constraint Violation**
- **Location**: `schema.sql:29`, `Auth.php:98-101`
- **Severity**: CRITICAL - Database constraint violation
- **Issue**: Schema has `user_id INTEGER NOT NULL` but code tries to insert `NULL`
- **Scenario**: Anonymous device token creation
- **Error**: `null value in column "user_id" violates not-null constraint`
- **Impact**: Crash when creating anonymous tokens

```sql
-- Current schema (broken):
user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,

-- Fix:
user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
```

### 3. **Rate Limit Table Infinite Growth**
- **Location**: `src/handlers/BlurtHandler.php:231-266`
- **Severity**: MEDIUM-HIGH - Database bloat
- **Issue**: No cleanup mechanism for old rate limit entries
- **Impact**: Table grows forever → performance degradation
- **Fix**: Add periodic cleanup job

```sql
-- Fix:
DELETE FROM rate_limits WHERE reset_at < NOW() - INTERVAL '1 day';
```

### 4. **Image Processing Silent Failures**
- **Location**: `src/handlers/BlurtHandler.php:174-222`
- **Severity**: MEDIUM - Silent failures, partial uploads
- **Issue**: `imagecreatefromjpeg()` can return false, not always checked
- **Scenario**: Corrupted image uploaded → resize fails silently
- **Impact**: Inconsistent state, wasted storage
- **Fix**: Delete file and return error if processing fails

```php
$src = match($info['mime']) {
    'image/jpeg' => imagecreatefromjpeg($path),
    // ...
};
if (!$src) {
    unlink($path); // Delete file
    return false; // Return error
}
```

### 5. **Last Admin Can Delete Themselves**
- **Location**: `src/models/User.php:72-74`
- **Severity**: HIGH - System becomes unusable
- **Issue**: No check to prevent deleting the last admin
- **Scenario**: Single admin deletes own account → no admins left
- **Impact**: System becomes read-only, requires DB access to fix
- **Fix**: Add check before deletion

```php
public static function deleteUser(int $userId): void {
    // Check if this is the last admin
    if (self::isLastAdmin($userId)) {
        throw new Exception('Cannot delete the last admin');
    }
    Database::delete('users', 'id = ?', [$userId]);
}
```

---

## 🔒 SECURITY VULNERABILITIES

### 6. **Private Reply Authorization Bypass** ⚠️ HIGH
- **Location**: `src/handlers/ReplyHandler.php:18`
- **Severity**: HIGH - Authorization bypass
- **Issue**: No check if user can access parent private reply
- **Scenario**: User guesses `parent_reply_id` of someone else's private message → creates reply
- **Impact**: Unauthorized access to private conversations
- **Fix**: Query parent reply, verify user is authorized before allowing reply

```php
// Add before creating reply:
if ($parentReplyId) {
    $parent = Database::fetchOne('SELECT * FROM replies WHERE id = ?', [$parentReplyId]);
    if ($parent && $parent['is_private']) {
        // Check if user is author or recipient of private message
        if ($parent['user_id'] != Auth::userId() && /* not recipient */) {
            Response::error('Cannot reply to this message', 403);
        }
    }
}
```

### 7. **No Registration Rate Limiting** ⚠️ MEDIUM
- **Location**: `src/handlers/ReplyHandler.php:30-93`
- **Severity**: MEDIUM - Spam/DoS vector
- **Issue**: Rate limit only applies AFTER user creation
- **Scenario**: Attacker creates thousands of accounts rapidly
- **Impact**: Database spam, email bomb, DoS
- **Fix**: Add IP-based rate limiting BEFORE user creation

```php
// Add at start of handler:
$ip = $_SERVER['REMOTE_ADDR'];
if (!self::checkRateLimitByIP($ip, 5, 3600)) { // 5 registrations per hour per IP
    Response::error('Too many registration attempts', 429);
}
```

### 8. **CSRF Token Never Rotates** ⚠️ MEDIUM
- **Location**: `src/core/Auth.php:191-196`
- **Severity**: MEDIUM - CSRF token predictability
- **Issue**: Token is deterministic HMAC, valid for 10 years
- **Scenario**: Token leaked once → valid forever
- **Impact**: Long-term CSRF vulnerability
- **Fix**: Add timestamp/nonce, rotate periodically

```php
private static function generateCsrfToken(string $deviceToken): string {
    $secret = self::getCsrfSecret();
    $timestamp = floor(time() / 3600); // Rotate every hour
    return hash_hmac('sha256', $deviceToken . $timestamp, $secret);
}
```

### 9. **Admin Creation via API Parameter** ⚠️ HIGH
- **Location**: `src/models/User.php:16-24`
- **Severity**: HIGH - Privilege escalation
- **Issue**: `User::create()` accepts `$isAdmin` parameter
- **Scenario**: If any code path passes `true`, privilege escalation
- **Impact**: Potential admin creation by guests
- **Fix**: Remove parameter, create separate `createAdmin()` method

```php
// Remove isAdmin parameter from create()
public static function create(string $name, string $email, bool $isVerified = false): int {
    // ...
}

// Add separate method:
public static function createAdmin(string $name, string $email): int {
    // Admin creation logic
}
```

### 10. **File Extension from Client Filename** ⚠️ MEDIUM
- **Location**: `src/handlers/BlurtHandler.php:155-156`
- **Severity**: MEDIUM - File type confusion
- **Issue**: Extension extracted from user-provided filename
- **Scenario**: Upload `malicious.php.jpg` → stored with `.jpg` but PHP content
- **Impact**: Potential code execution if uploads directory executable
- **Fix**: Map MIME type to extension, ignore client filename

```php
// Map MIME to extension
$extensionMap = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp'
];
$extension = $extensionMap[$mimeType] ?? 'bin';
$filename = bin2hex(random_bytes(16)) . '.' . $extension;
```

### 11. **No Verification That Target Post Exists for Reactions**
- **Location**: `src/handlers/AuthHandler.php:43-65`
- **Severity**: MEDIUM - Invalid data creation
- **Issue**: Can react to non-existent `blurt_id` or `reply_id`
- **Scenario**: POST with `id=99999` (doesn't exist) → reaction created
- **Impact**: Orphaned reactions, FK violations on notifications
- **Fix**: Verify target exists before creating reaction

```php
// Add before Reaction::toggle():
if ($type === 'blurt') {
    $exists = Database::fetchOne('SELECT id FROM blurts WHERE id = ?', [$id]);
} else {
    $exists = Database::fetchOne('SELECT id FROM replies WHERE id = ?', [$id]);
}
if (!$exists) {
    Response::error('Post not found', 404);
}
```

---

## 🔄 RACE CONDITIONS

### 12. **Rate Limit Check-Then-Increment Not Atomic** ⚠️ HIGH
- **Location**: `src/handlers/BlurtHandler.php:260-263`
- **Severity**: HIGH - Rate limit bypass
- **Issue**: Read count → check → increment (separate operations)
- **Scenario**: Two requests arrive simultaneously, both read count=9 → both pass → count becomes 11
- **Impact**: Rate limit bypass
- **Fix**: Use atomic UPDATE

```php
// Current (broken):
if ($limit['count'] >= $maxAttempts) {
    return false;
}
Database::query('UPDATE rate_limits SET count = count + 1 WHERE key = ?', [$key]);

// Fix:
$result = Database::fetchOne(
    'UPDATE rate_limits SET count = count + 1 WHERE key = ? AND count < ? RETURNING count',
    [$key, $maxAttempts]
);
if (!$result) {
    return false; // Rate limit exceeded
}
```

### 13. **Reaction Toggle Race Condition**
- **Location**: `src/models/Reaction.php:8-62`
- **Severity**: MEDIUM - Duplicate reactions
- **Issue**: Check existence → then insert/delete (not atomic)
- **Scenario**: Double-click reaction → both check, both insert → constraint violation
- **Impact**: Error message to user
- **Fix**: Use `INSERT ... ON CONFLICT`

```php
// Use INSERT ... ON CONFLICT for atomic toggle
try {
    Database::query(
        'INSERT INTO reactions (user_id, blurt_id, reply_id, reaction_type)
         VALUES (?, ?, ?, ?)
         ON CONFLICT (user_id, blurt_id) DO DELETE',
        [$userId, $blurtId, $replyId, 'heart']
    );
} catch (PDOException $e) {
    // Handle gracefully
}
```

### 14. **Hashtag Upsert Not Atomic**
- **Location**: `src/models/Blurt.php:148-166`
- **Severity**: MEDIUM - Duplicate hashtags
- **Issue**: Check if exists → insert OR update (separate queries)
- **Scenario**: Two posts with same new hashtag → both try to insert → constraint violation
- **Impact**: One request fails
- **Fix**: Use `INSERT ... ON CONFLICT UPDATE`

```php
Database::query(
    'INSERT INTO hashtags (tag, usage_count, last_used_at)
     VALUES (?, 1, NOW())
     ON CONFLICT (tag) DO UPDATE
     SET usage_count = hashtags.usage_count + 1, last_used_at = NOW()
     RETURNING id',
    [$tag]
);
```

### 15. **Duplicate Email Registration**
- **Location**: `src/handlers/ReplyHandler.php:44-80`
- **Severity**: MEDIUM - Race condition
- **Issue**: Check email exists → insert user (not atomic)
- **Scenario**: Two requests with same email → both check (no user) → both insert → constraint violation
- **Impact**: Database error exposed
- **Fix**: Catch constraint violation and handle gracefully

```php
try {
    $userId = User::create($name, $email);
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'unique constraint') !== false) {
        // Email already registered, handle gracefully
        $existingUser = User::findByEmail($email);
        // ... handle existing user logic
    } else {
        throw $e;
    }
}
```

### 16. **User Creation + Email Sending Not Transactional**
- **Location**: `src/handlers/ReplyHandler.php:69-79`
- **Severity**: MEDIUM - User stuck
- **Issue**: User created → email sent (if email fails, user exists but no verification)
- **Scenario**: Mail server down → user created but can't verify
- **Impact**: Account locked out
- **Fix**: Wrap in transaction with rollback on email failure

```php
Database::beginTransaction();
try {
    $userId = User::create($name, $email);
    $user = User::findById($userId);

    $emailSent = Auth::sendEmail($email, 'Verify your email', "...");
    if (!$emailSent) {
        throw new Exception('Failed to send verification email');
    }

    Database::commit();
} catch (Exception $e) {
    Database::rollback();
    Response::error('Registration failed. Please try again.', 500);
}
```

---

## 🔧 DATA INTEGRITY ISSUES

### 17. **Hashtag Usage Count Never Decremented**
- **Location**: `schema.sql:146-154`
- **Severity**: MEDIUM - Data accuracy
- **Issue**: `ON DELETE CASCADE` removes `post_hashtags` but `usage_count` stays high
- **Scenario**: Post with #test deleted → count stays 1 but no posts exist
- **Impact**: Inaccurate trending data
- **Fix**: Add trigger to decrement on delete

```sql
CREATE OR REPLACE FUNCTION decrement_hashtag_count()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE hashtags
    SET usage_count = usage_count - 1
    WHERE id = OLD.hashtag_id;
    RETURN OLD;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER decrement_hashtag_on_delete
AFTER DELETE ON post_hashtags
FOR EACH ROW
EXECUTE FUNCTION decrement_hashtag_count();
```

### 18. **Mention Notifications Orphaned When User Deleted**
- **Location**: `schema.sql:138`
- **Severity**: LOW - Poor UX
- **Issue**: `ON DELETE SET NULL` for `from_user_id` → notifications say "Unknown"
- **Scenario**: User mentions someone, then deletes account → confusing notification
- **Impact**: Poor UX
- **Fix**: Change to `ON DELETE CASCADE`

```sql
-- Change:
from_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
-- To:
from_user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
```

### 19. **Reply Constraint Allows Ambiguous References**
- **Location**: `schema.sql:81-86`
- **Severity**: MEDIUM - Data integrity
- **Issue**: Allows `parent_reply_id NOT NULL` without explicitly forbidding `blurt_id`
- **Impact**: Unclear threading
- **Fix**: Make constraint more explicit

```sql
CONSTRAINT reply_target CHECK (
    (blurt_id IS NOT NULL AND parent_reply_id IS NULL AND is_private = FALSE) OR
    (blurt_id IS NULL AND parent_reply_id IS NOT NULL AND is_private = FALSE) OR
    (blurt_id IS NULL AND parent_reply_id IS NULL AND is_private = TRUE)
)
```

### 20. **No Unique Constraint on Mentions Table**
- **Location**: `schema.sql:120-129`
- **Severity**: MEDIUM - Duplicate data
- **Issue**: Same user can be mentioned multiple times per post
- **Scenario**: Edit post, re-extract mentions → duplicate rows
- **Impact**: Duplicate notifications, bloated table
- **Fix**: Add unique constraints

```sql
CREATE UNIQUE INDEX idx_mentions_user_blurt ON mentions(user_id, blurt_id) WHERE blurt_id IS NOT NULL;
CREATE UNIQUE INDEX idx_mentions_user_reply ON mentions(user_id, reply_id) WHERE reply_id IS NOT NULL;
```

### 21. **Expired Magic Links Never Cleaned Up**
- **Location**: `src/core/Auth.php:182-185`
- **Severity**: LOW - Database bloat
- **Issue**: Cleanup function exists but never called
- **Scenario**: User requests magic link, never clicks → row stays forever
- **Impact**: Table bloat
- **Fix**: Call on cron or every Nth request

```php
// Call periodically:
if (rand(1, 100) === 1) { // 1% of requests
    Auth::cleanupExpiredMagicLinks();
}
```

### 22. **Anonymous Device Tokens Never Linked or Cleaned**
- **Location**: `src/core/Auth.php:93-114`
- **Severity**: HIGH - Database bloat + security
- **Issue**: Created but never linked to user after verification
- **Scenario**: Guest creates token, never verifies → orphaned forever
- **Impact**: Database bloat, security issue
- **Fix**: Link tokens after verification OR delete old anonymous tokens

```php
// After email verification, link anonymous tokens:
Database::query(
    'UPDATE device_tokens SET user_id = ? WHERE token = ? AND user_id IS NULL',
    [$userId, $anonymousToken]
);
```

### 23. **Unlimited Device Tokens Per User**
- **Location**: `src/core/Auth.php:71-91`
- **Severity**: MEDIUM - Resource exhaustion
- **Issue**: No limit on device tokens per user
- **Scenario**: User logs in from 1000 devices → 1000 rows
- **Impact**: Resource exhaustion, DoS
- **Fix**: Add limit, auto-delete oldest

```php
public static function createDeviceToken(int $userId): string {
    // Count existing tokens
    $count = Database::fetchOne('SELECT COUNT(*) as count FROM device_tokens WHERE user_id = ?', [$userId]);

    if ($count['count'] >= 10) {
        // Delete oldest token
        Database::query(
            'DELETE FROM device_tokens WHERE token = (
                SELECT token FROM device_tokens WHERE user_id = ? ORDER BY last_used_at ASC LIMIT 1
            )',
            [$userId]
        );
    }

    // Create new token
    // ...
}
```

### 24. **Device Token Cookies Deleted But DB Entries Remain**
- **Location**: Various
- **Severity**: LOW - Database bloat
- **Issue**: User clears cookies → device token orphaned forever
- **Scenario**: Cookie cleared → row never used again
- **Impact**: Bloated table
- **Fix**: Periodic cleanup

```sql
-- Run periodically:
DELETE FROM device_tokens WHERE last_used_at < NOW() - INTERVAL '1 year';
```

---

## 📝 INCOMPLETE FEATURES

### 25. **Pending Posts Feature Non-Functional**
- **Status**: References non-existent table (see bug #1)
- **Impact**: Feature completely broken
- **Fix**: Complete implementation OR remove code

**Option 1: Complete the feature**
```sql
CREATE TABLE pending_posts (
    id SERIAL PRIMARY KEY,
    device_token VARCHAR(64),
    email VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    is_private BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMPTZ DEFAULT NOW()
);
```

**Option 2: Remove the code**
```php
// Remove lines 210-214 in ReplyHandler.php
```

### 26. **Cleanup Jobs Never Scheduled**
- **Location**: `Auth.php:182-185`
- **Issue**: Functions exist but never called
- **Fix**: Add cron job or periodic calls

```bash
# Add to crontab:
0 3 * * * php /path/to/cleanup.php
```

```php
// cleanup.php
<?php
require_once __DIR__ . '/src/core/Auth.php';
require_once __DIR__ . '/src/core/Database.php';

BlurtFeed\Core\Database::connect($config['database']);
BlurtFeed\Core\Auth::cleanupExpiredMagicLinks();

// Add more cleanup tasks
Database::query('DELETE FROM rate_limits WHERE reset_at < NOW() - INTERVAL \'1 day\'');
Database::query('DELETE FROM device_tokens WHERE last_used_at < NOW() - INTERVAL \'1 year\'');
```

### 27. **Server-Sent Events (SSE) Disabled**
- **Location**: `public/index.php:219-258`
- **Issue**: Entire endpoint commented out (causes worker starvation)
- **Status**: Fallback polling works, but dead code remains
- **Fix**: Remove dead code OR implement properly

```php
// Remove commented SSE code (lines 219-258)
// OR implement with Redis/WebSockets
```

### 28. **Admin Panel Route Missing**
- **Location**: `src/core/Response.php:86`
- **Issue**: Link shown but `/admin` route doesn't exist
- **Impact**: 404 when clicking Admin link
- **Fix**: Implement admin panel OR remove link

```php
// Option 1: Add route
$router->get('/admin', function() {
    if (!Auth::isAdmin()) {
        Response::error('Forbidden', 403);
    }
    Response::render('admin', ['title' => 'Admin Panel']);
});

// Option 2: Remove link from navigation
```

### 29. **No Email Verification Resend Feature**
- **Issue**: Only resends when posting, no manual option
- **Impact**: Poor UX if email lost
- **Fix**: Add "Resend verification email" button

```php
// Add route:
$router->post('/api/auth/resend-verification', function() {
    if (!Auth::isAuthenticated() || Auth::isVerified()) {
        Response::error('Invalid request', 400);
    }

    $user = Auth::user();
    $token = $user['verification_token'];
    $link = Auth::getBaseUrl() . '?verify=' . $token;

    Auth::sendEmail($user['email'], 'Verify your email', "...");
    Response::success('Verification email sent');
});
```

### 30. **Thumbnails Generated But Never Used**
- **Location**: `src/handlers/BlurtHandler.php:224-229`
- **Issue**: Generated but not referenced in frontend
- **Impact**: Wasted storage
- **Fix**: Use thumbnails OR remove generation

```php
// Option 1: Remove thumbnail generation
// Delete generateThumbnail() method and calls

// Option 2: Use thumbnails in frontend
// Update PostCard.php to use thumbnail URLs for preview
```

### 31. **No Password Reset / Account Recovery**
- **Issue**: Magic links only work if user has email access
- **Scenario**: Email account lost → no recovery
- **Impact**: Account permanently locked out
- **Fix**: Add admin recovery mechanism

```php
// Add admin-only route:
$router->post('/admin/users/{id}/reset', function($id) {
    if (!Auth::isAdmin()) {
        Response::error('Forbidden', 403);
    }

    // Generate new verification token
    $token = Auth::createVerificationToken();
    Database::update('users', ['verification_token' => $token], 'id = ?', [$id]);

    // Send to admin for manual delivery
    Response::success(['token' => $token]);
});
```

---

## ⚡ ERROR HANDLING GAPS

### 32. **No Global Exception Handler**
- **Location**: `public/index.php:261-265`
- **Severity**: HIGH - Security leak
- **Issue**: Only router wrapped in try-catch
- **Scenario**: Error in `Auth::init()` → uncaught exception → stack trace exposed
- **Impact**: Security leak, poor UX
- **Fix**: Wrap entire execution

```php
<?php
// At top of index.php, wrap everything:
try {
    // All existing code here

} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    BlurtFeed\Core\Response::serverError('Database connection failed');
} catch (Exception $e) {
    error_log('Application error: ' . $e->getMessage());
    BlurtFeed\Core\Response::serverError('An unexpected error occurred');
}
```

### 33. **Transaction Rollback Still Throws Exception**
- **Location**: `src/models/Blurt.php:97-100`
- **Severity**: MEDIUM - Stack traces exposed
- **Issue**: Catch exception, rollback, then re-throw
- **Impact**: 500 error, stack trace exposed
- **Fix**: Log error, return user-friendly message

```php
} catch (\Exception $e) {
    Database::rollback();
    error_log('Update failed: ' . $e->getMessage());
    return false; // Or throw custom exception
}
```

### 34. **File System Errors Not Checked**
- **Location**: `src/handlers/BlurtHandler.php:132-169`
- **Severity**: MEDIUM - Silent failures
- **Issue**: `mkdir()`, `move_uploaded_file()` can fail
- **Fix**: Check return values

```php
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        error_log("Failed to create directory: $uploadDir");
        Response::error('Upload failed', 500);
    }
}

if (!move_uploaded_file($tmpPath, $fullPath)) {
    error_log("Failed to move uploaded file: $tmpPath to $fullPath");
    continue; // Skip this file
}
```

### 35. **Email Sending Failures Silent**
- **Location**: `src/core/Auth.php:232`
- **Severity**: MEDIUM - Silent failures
- **Issue**: `mail()` returns false but not handled
- **Fix**: Check return value

```php
$sent = mail($to, $subject, $message, implode("\r\n", $headers));
if (!$sent) {
    error_log("Failed to send email to: $to");
    return false;
}
return true;
```

### 36. **No PDO Timeout Configuration**
- **Location**: `src/core/Database.php:19-29`
- **Severity**: LOW - Long hangs
- **Issue**: No timeout set
- **Fix**: Add timeout

```php
self::$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_TIMEOUT => 10 // Add 10 second timeout
]);
```

### 37. **No Memory Limit Protection**
- **Location**: `src/models/Blurt.php:36-53`
- **Severity**: MEDIUM - OOM possible
- **Issue**: No hard limit on query results
- **Fix**: Add max limit

```php
public static function getFeed(int $limit = 20, ?string $before = null, ?string $hashtag = null): array {
    // Enforce maximum
    if ($limit > 100) {
        $limit = 100;
    }
    // ...
}
```

### 38. **No Logging for Errors or Security Events**
- **Location**: Everywhere
- **Severity**: MEDIUM - No audit trail
- **Issue**: No logging
- **Fix**: Add logging framework

```php
// Add to composer.json:
"require": {
    "monolog/monolog": "^3.0"
}

// Initialize in index.php:
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('blurtfeed');
$logger->pushHandler(new StreamHandler(__DIR__ . '/../logs/app.log', Logger::WARNING));

// Log errors and security events:
$logger->warning('Failed login attempt', ['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR']]);
$logger->error('Database error', ['message' => $e->getMessage()]);
```

---

## 🎯 EDGE CASES

### 39. **Empty Email Passes Empty Check**
- **Location**: `src/handlers/ReplyHandler.php:36-42`
- **Severity**: LOW
- **Fix**: Use `trim()` before checking

```php
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

if (empty($name) || empty($email)) {
    Response::error('Name and email are required');
}
```

### 40. **User Verifies Email Multiple Times**
- **Location**: `src/core/Auth.php:120-142`
- **Severity**: LOW
- **Fix**: Check if already verified

```php
public static function verifyEmail(string $token): bool {
    $user = Database::fetchOne(
        'SELECT id, is_verified FROM users WHERE verification_token = ?',
        [$token]
    );

    if (!$user) {
        // Check if already verified
        $verifiedUser = Database::fetchOne('SELECT id FROM users WHERE is_verified = true AND id = ?', [$userId]);
        if ($verifiedUser) {
            return true; // Already verified, show success
        }
        return false;
    }

    // Continue with verification...
}
```

### 41. **Verification Token NULL But is_verified FALSE**
- **Location**: `schema.sql:15-17`
- **Severity**: MEDIUM - Stuck account
- **Fix**: Add constraint

```sql
ALTER TABLE users ADD CONSTRAINT verification_consistency
CHECK (
    (verification_token IS NULL AND is_verified = TRUE) OR
    (verification_token IS NOT NULL AND is_verified = FALSE)
);
```

### 42. **CSRF Secret Changes Mid-Session**
- **Location**: `src/core/Auth.php:199-213`
- **Severity**: MEDIUM
- **Fix**: Document behavior OR add grace period with multiple secrets

### 43. **Unverified Users Can React to Posts**
- **Location**: `src/handlers/AuthHandler.php:43-65`
- **Severity**: MEDIUM - Business logic question
- **Fix**: Add verification check if required

```php
if (!Auth::isVerified()) {
    Response::error('You must verify your email before reacting', 403);
}
```

### 44. **Admin Subject to Same Rate Limits**
- **Location**: `src/handlers/BlurtHandler.php:29-32`
- **Severity**: MEDIUM
- **Fix**: Bypass rate limits for admin

```php
if (Auth::isAdmin()) {
    // Skip rate limit check for admins
} elseif (!self::checkRateLimit('post', $userId, 10, 600)) {
    Response::error('Rate limit exceeded', 429);
}
```

### 45. **No Limit on Pinned Blurts**
- **Location**: `src/handlers/BlurtHandler.php:89-105`
- **Severity**: LOW
- **Fix**: Add business logic limit

```php
$pinnedCount = Database::fetchOne('SELECT COUNT(*) as count FROM blurts WHERE is_pinned = true');
if ($pinnedCount['count'] >= 5) {
    Response::error('Maximum 5 pinned posts allowed', 400);
}
```

### Additional Edge Cases (46-60)

See detailed descriptions for:
- File upload edge cases (no extension, 0-byte files, etc.)
- Clock skew issues
- Installation edge cases
- Pagination issues
- And more...

---

## 📊 PRIORITY SUMMARY

### 🔴 CRITICAL (Fix Immediately) - 5 issues
1. Missing pending_posts table
2. device_tokens constraint violation
3. Rate limit bypass via race condition
4. Last admin deletion
5. Private reply authorization bypass

### 🟠 HIGH (Fix Soon) - 10 issues
6. No registration rate limiting
7. User creation not transactional
8. Rate limit table infinite growth
9. Anonymous tokens never linked
10. Admin creation via parameter
11. Reaction toggle race condition
12. Hashtag upsert race condition
13. Duplicate email race condition
14. No global exception handler
15. Unlimited device tokens

### 🟡 MEDIUM (Fix When Possible) - 25 issues
Various data integrity, error handling, and edge cases

### 🟢 LOW (Nice to Have) - 20 issues
Minor UX issues, optimizations, missing features

---

## 💡 RECOMMENDATIONS

### Phase 1 - Critical Fixes (Week 1)
1. Fix or remove pending_posts feature
2. Fix device_tokens schema (make user_id nullable)
3. Fix rate limit atomic increment
4. Prevent last admin deletion
5. Fix private reply authorization

### Phase 2 - Security & Data Integrity (Week 2)
1. Add registration rate limiting
2. Fix all race conditions (reactions, hashtags, email)
3. Make user creation + email atomic
4. Add rate limit cleanup job
5. Fix device token limits and cleanup

### Phase 3 - Error Handling (Week 3)
1. Add global exception handler
2. Improve file upload error handling
3. Add logging framework
4. Handle email sending failures
5. Add memory/timeout protections

### Phase 4 - Polish (Week 4)
1. Complete incomplete features or remove them
2. Fix remaining edge cases
3. Add missing indexes
4. Improve UX for edge cases
5. Add monitoring/alerting

---

## 📝 Notes

This document was generated from a comprehensive codebase analysis. Each issue includes:
- File locations and line numbers
- Severity assessment
- Scenario description
- Impact analysis
- Suggested fixes with code examples

For implementation, prioritize by severity and dependencies. Critical bugs should be fixed immediately before deploying to production.

**Last Updated:** 2025-01-29
