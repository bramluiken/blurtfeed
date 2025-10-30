<?php

namespace BlurtFeed\Core;

/**
 * Security Helper Class
 *
 * Provides centralized security utilities for:
 * - Output encoding (XSS prevention)
 * - Input validation
 * - Input sanitization
 * - File upload security with AVIF conversion
 * - Database security (table/column validation)
 * - Security headers
 * - Cryptographic utilities
 *
 * Usage Examples:
 *
 * // Output encoding
 * echo Security::escapeHtml($userContent);
 * echo '<div data-id="' . Security::escapeAttribute($id) . '">';
 *
 * // Input validation
 * if (!Security::validateEmail($email)) {
 *     throw new Exception('Invalid email');
 * }
 *
 * // File uploads
 * $result = Security::validateAndConvertUpload($_FILES['image']);
 * if (!$result['valid']) {
 *     throw new Exception($result['error']);
 * }
 *
 * // Security headers
 * Security::setSecurityHeaders();
 */
class Security
{
    // Allowed tables for database queries
    private const ALLOWED_TABLES = [
        'users',
        'blurts',
        'replies',
        'reactions',
        'notifications',
        'device_tokens',
        'email_auth_tokens',
        'rate_limits'
    ];

    // Allowed image MIME types for upload
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/avif'
    ];

    // Maximum upload file size (5MB)
    private const MAX_UPLOAD_SIZE = 5 * 1024 * 1024;

    // Maximum image dimensions
    private const MAX_IMAGE_WIDTH = 2048;
    private const MAX_IMAGE_HEIGHT = 2048;

    // Username validation rules
    private const USERNAME_MIN_LENGTH = 1;
    private const USERNAME_MAX_LENGTH = 100;

    // ============================================================================
    // OUTPUT ENCODING (XSS Prevention)
    // ============================================================================

    /**
     * Escape HTML content for safe output
     *
     * @param string $value The value to escape
     * @return string The escaped value
     */
    public static function escapeHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Escape HTML attribute value
     * Alias for escapeHtml() for semantic clarity
     *
     * @param string $value The attribute value to escape
     * @return string The escaped value
     */
    public static function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Escape JavaScript string value
     *
     * @param string $value The value to escape
     * @return string The escaped value (without quotes)
     */
    public static function escapeJs(string $value): string
    {
        // Convert to JSON without quotes, then strip the quotes
        $escaped = json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return substr($escaped, 1, -1); // Remove surrounding quotes
    }

    /**
     * Escape URL component
     *
     * @param string $value The URL component to escape
     * @return string The escaped value
     */
    public static function escapeUrl(string $value): string
    {
        return rawurlencode($value);
    }

    /**
     * Safely encode value as JSON
     *
     * @param mixed $value The value to encode
     * @return string The JSON-encoded value
     */
    public static function escapeJson(mixed $value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    // ============================================================================
    // INPUT VALIDATION
    // ============================================================================

    /**
     * Validate email address
     *
     * @param string $email The email to validate
     * @return bool True if valid
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate username format
     * Allows Unicode letters and spaces, trimmed
     *
     * @param string $username The username to validate
     * @return bool True if valid
     */
    public static function validateUsername(string $username): bool
    {
        $trimmed = trim($username);

        // Check length
        $length = mb_strlen($trimmed, 'UTF-8');
        if ($length < self::USERNAME_MIN_LENGTH || $length > self::USERNAME_MAX_LENGTH) {
            return false;
        }

        // Allow Unicode letters, spaces, and common punctuation
        // Pattern: letters (any language), spaces, apostrophes, hyphens, periods
        return preg_match('/^[\p{L}\p{M}\s\'\-\.]+$/u', $trimmed) === 1;
    }

    /**
     * Sanitize username (trim whitespace)
     *
     * @param string $username The username to sanitize
     * @return string The sanitized username
     */
    public static function sanitizeUsername(string $username): string
    {
        return trim($username);
    }

    /**
     * Validate URL format
     *
     * @param string $url The URL to validate
     * @param bool $requireHttps Whether to require HTTPS
     * @return bool True if valid
     */
    public static function validateUrl(string $url, bool $requireHttps = false): bool
    {
        $valid = filter_var($url, FILTER_VALIDATE_URL) !== false;

        if ($valid && $requireHttps) {
            return str_starts_with($url, 'https://');
        }

        return $valid;
    }

    /**
     * Validate media URL (uploaded file path)
     * Format: /uploads/YYYY/MM/[hash].[ext]
     *
     * @param string $url The media URL to validate
     * @return bool True if valid
     */
    public static function validateMediaUrl(string $url): bool
    {
        return preg_match('#^/uploads/\d{4}/\d{2}/[a-f0-9]{32}\.(avif|jpg|jpeg|png|gif|webp)$#', $url) === 1;
    }

    /**
     * Validate integer value with optional range
     *
     * @param mixed $value The value to validate
     * @param int|null $min Minimum value (inclusive)
     * @param int|null $max Maximum value (inclusive)
     * @return int|null The validated integer, or null if invalid
     */
    public static function validateInteger(mixed $value, ?int $min = null, ?int $max = null): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        $int = (int)$value;

        if ($min !== null && $int < $min) {
            return null;
        }

        if ($max !== null && $int > $max) {
            return null;
        }

        return $int;
    }

    /**
     * Validate string length
     *
     * @param string $value The string to validate
     * @param int $min Minimum length
     * @param int $max Maximum length
     * @return bool True if valid
     */
    public static function validateLength(string $value, int $min, int $max): bool
    {
        $length = mb_strlen($value, 'UTF-8');
        return $length >= $min && $length <= $max;
    }



    // ============================================================================
    // INPUT SANITIZATION
    // ============================================================================

    /**
     * Sanitize general string input (remove control characters)
     *
     * @param string $input The input to sanitize
     * @return string The sanitized string
     */
    public static function sanitizeString(string $input): string
    {
        return self::stripControlCharacters(trim($input));
    }

    /**
     * Strip control characters from string
     * Keeps newlines and tabs
     *
     * @param string $input The input string
     * @return string String without control characters
     */
    public static function stripControlCharacters(string $input): string
    {
        // Remove control characters except newline, carriage return, and tab
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $input);
    }

    /**
     * Sanitize filename for safe storage
     *
     * @param string $filename Original filename
     * @return string Safe filename with only alphanumeric and basic chars
     */
    public static function sanitizeFilename(string $filename): string
    {
        // Get extension
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $basename = pathinfo($filename, PATHINFO_FILENAME);

        // Remove special characters, keep only alphanumeric, dash, underscore
        $basename = preg_replace('/[^a-zA-Z0-9_-]/', '', $basename);

        // Limit length
        $basename = substr($basename, 0, 200);

        return $basename . '.' . $extension;
    }

    // ============================================================================
    // FILE UPLOAD SECURITY
    // ============================================================================

    /**
     * Validate and convert uploaded file to AVIF format
     *
     * @param array $file The $_FILES array element
     * @return array ['valid' => bool, 'error' => string|null, 'path' => string|null, 'url' => string|null]
     */
    public static function validateAndConvertUpload(array $file): array
    {
        // Check for upload errors
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Invalid file upload', 'path' => null, 'url' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => self::getUploadErrorMessage($file['error']), 'path' => null, 'url' => null];
        }

        // Validate file size
        if ($file['size'] > self::MAX_UPLOAD_SIZE) {
            return ['valid' => false, 'error' => 'File too large (max 5MB)', 'path' => null, 'url' => null];
        }

        // Validate MIME type
        $mimeType = mime_content_type($file['tmp_name']);
        if (!in_array($mimeType, self::ALLOWED_IMAGE_MIMES, true)) {
            return ['valid' => false, 'error' => 'Invalid file type. Only images allowed.', 'path' => null, 'url' => null];
        }

        // Load image based on MIME type
        $image = self::loadImage($file['tmp_name'], $mimeType);
        if ($image === false) {
            return ['valid' => false, 'error' => 'Failed to load image', 'path' => null, 'url' => null];
        }

        // Get original dimensions
        $width = imagesx($image);
        $height = imagesy($image);

        // Resize if needed
        if ($width > self::MAX_IMAGE_WIDTH || $height > self::MAX_IMAGE_HEIGHT) {
            $image = self::resizeImage($image, $width, $height, self::MAX_IMAGE_WIDTH, self::MAX_IMAGE_HEIGHT);
        }

        // Generate secure filename
        $hash = bin2hex(random_bytes(16));
        $year = date('Y');
        $month = date('m');
        $filename = $hash . '.avif';

        // Create directory structure
        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $year . '/' . $month;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filePath = $uploadDir . '/' . $filename;
        $fileUrl = '/uploads/' . $year . '/' . $month . '/' . $filename;

        // Convert and save as AVIF
        $success = self::saveAsAvif($image, $filePath);
        imagedestroy($image);

        if (!$success) {
            return ['valid' => false, 'error' => 'Failed to save image', 'path' => null, 'url' => null];
        }

        return ['valid' => true, 'error' => null, 'path' => $filePath, 'url' => $fileUrl];
    }

    /**
     * Load image from file based on MIME type
     *
     * @param string $path File path
     * @param string $mimeType MIME type
     * @return \GdImage|false Image resource or false on failure
     */
    private static function loadImage(string $path, string $mimeType): \GdImage|false
    {
        return match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/avif' => @imagecreatefromavif($path),
            default => false
        };
    }

    /**
     * Resize image maintaining aspect ratio
     *
     * @param \GdImage $image Original image
     * @param int $origWidth Original width
     * @param int $origHeight Original height
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return \GdImage Resized image
     */
    private static function resizeImage(\GdImage $image, int $origWidth, int $origHeight, int $maxWidth, int $maxHeight): \GdImage
    {
        $ratio = min($maxWidth / $origWidth, $maxHeight / $origHeight);
        $newWidth = (int)($origWidth * $ratio);
        $newHeight = (int)($origHeight * $ratio);

        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);

        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        return $newImage;
    }

    /**
     * Save image as AVIF format
     *
     * @param \GdImage $image Image resource
     * @param string $path Destination path
     * @return bool Success
     */
    private static function saveAsAvif(\GdImage $image, string $path): bool
    {
        // Check if AVIF support is available
        if (function_exists('imageavif')) {
            return imageavif($image, $path, 80); // Quality 80
        }

        // Fallback to WebP if AVIF not available
        if (function_exists('imagewebp')) {
            $webpPath = preg_replace('/\.avif$/', '.webp', $path);
            return imagewebp($image, $webpPath, 80);
        }

        // Fallback to JPEG if WebP not available
        $jpegPath = preg_replace('/\.avif$/', '.jpg', $path);
        return imagejpeg($image, $jpegPath, 85);
    }

    /**
     * Get human-readable upload error message
     *
     * @param int $errorCode PHP upload error code
     * @return string Error message
     */
    private static function getUploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File too large',
            UPLOAD_ERR_PARTIAL => 'File upload incomplete',
            UPLOAD_ERR_NO_FILE => 'No file uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Server configuration error',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
            UPLOAD_ERR_EXTENSION => 'Upload blocked by extension',
            default => 'Unknown upload error'
        };
    }

    /**
     * Check if MIME type is allowed for upload
     *
     * @param string $mimeType MIME type to check
     * @return bool True if allowed
     */
    public static function isAllowedMimeType(string $mimeType): bool
    {
        return in_array($mimeType, self::ALLOWED_IMAGE_MIMES, true);
    }

    // ============================================================================
    // DATABASE SECURITY
    // ============================================================================

    /**
     * Validate table name against whitelist
     *
     * @param string $table Table name to validate
     * @return bool True if valid
     */
    public static function validateTableName(string $table): bool
    {
        return in_array($table, self::ALLOWED_TABLES, true);
    }

    /**
     * Get list of allowed table names
     *
     * @return array List of allowed tables
     */
    public static function getAllowedTables(): array
    {
        return self::ALLOWED_TABLES;
    }

    /**
     * Escape PostgreSQL array for safe insertion
     *
     * @param array $values Array values
     * @return string PostgreSQL array string
     */
    public static function escapePgArray(array $values): string
    {
        // Use JSON encoding for safety, then cast to array in SQL
        return json_encode($values);
    }

    /**
     * Quote PostgreSQL identifier (table/column name)
     *
     * @param string $identifier The identifier to quote
     * @return string Quoted identifier
     */
    public static function quoteIdentifier(string $identifier): string
    {
        // Remove any existing quotes and escape internal quotes
        $identifier = str_replace('"', '""', $identifier);
        return '"' . $identifier . '"';
    }

    // ============================================================================
    // SECURITY HEADERS
    // ============================================================================

    /**
     * Set all recommended security headers
     *
     * @param string|null $cspPolicy Custom CSP policy (null for moderate default)
     * @return void
     */
    public static function setSecurityHeaders(?string $cspPolicy = null): void
    {
        // Content Security Policy (moderate)
        if ($cspPolicy === null) {
            $cspPolicy = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline'", // Allow inline scripts for now
                "style-src 'self' 'unsafe-inline'",  // Allow inline styles
                "img-src 'self' data: https:",       // Allow images from self, data URLs, and HTTPS
                "font-src 'self' data:",
                "connect-src 'self'",
                "media-src 'self'",
                "object-src 'none'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "upgrade-insecure-requests"
            ]);
        }
        header("Content-Security-Policy: " . $cspPolicy);

        // Prevent clickjacking
        header("X-Frame-Options: DENY");

        // Prevent MIME type sniffing
        header("X-Content-Type-Options: nosniff");

        // XSS protection (legacy, but doesn't hurt)
        header("X-XSS-Protection: 1; mode=block");

        // Referrer policy (send referrer only for same origin)
        header("Referrer-Policy: strict-origin-when-cross-origin");

        // Permissions policy (disable unnecessary features)
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    }

    /**
     * Set Content Security Policy header
     *
     * @param array $policy CSP directives as key-value pairs
     * @return void
     */
    public static function setCspHeader(array $policy): void
    {
        $policyString = implode('; ', array_map(
            fn($key, $value) => "$key $value",
            array_keys($policy),
            array_values($policy)
        ));
        header("Content-Security-Policy: " . $policyString);
    }

    // ============================================================================
    // CRYPTOGRAPHIC UTILITIES
    // ============================================================================

    /**
     * Generate cryptographically secure random token
     *
     * @param int $length Token length in bytes (output will be hex, so 2x length)
     * @return string Hex-encoded token
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Timing-safe string comparison
     *
     * @param string $a First string
     * @param string $b Second string
     * @return bool True if equal
     */
    public static function constantTimeCompare(string $a, string $b): bool
    {
        return hash_equals($a, $b);
    }

    // ============================================================================
    // RATE LIMITING (Future enhancement - placeholder)
    // ============================================================================

    /**
     * Check rate limit for action
     * Note: Currently delegates to Auth::checkRateLimit() for backwards compatibility
     *
     * @param string $action Action identifier
     * @param string $identifier User/IP identifier
     * @param int $maxAttempts Maximum attempts
     * @param int $windowSeconds Time window in seconds
     * @return bool True if within limit
     */
    public static function checkRateLimit(string $action, string $identifier, int $maxAttempts, int $windowSeconds): bool
    {
        // TODO: Implement centralized rate limiting
        // For now, this is handled in Auth class
        return true;
    }
}
