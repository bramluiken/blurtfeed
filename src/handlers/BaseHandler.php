<?php

namespace BlurtFeed\Handlers;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Response;

abstract class BaseHandler {
    /**
     * Validate CSRF token from POST request
     *
     * @throws void Exits with error response if CSRF validation fails
     */
    protected static function validateCsrf(): void {
        if (!Auth::validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('Invalid CSRF token', 403);
        }
    }

    /**
     * Validate content length
     *
     * @param string $content The content to validate
     * @param int $maxLength Maximum allowed length
     * @throws void Exits with error response if validation fails
     */
    protected static function validateContent(string $content, int $maxLength = 5000): void {
        if (empty($content)) {
            Response::error('Content is required');
        }

        if (strlen($content) > $maxLength) {
            Response::error('Content too long (max ' . $maxLength . ' characters)');
        }
    }

    /**
     * Require admin privileges
     *
     * @throws void Exits with error response if user is not admin
     */
    protected static function requireAdmin(): void {
        if (!Auth::isAdmin()) {
            Response::error('Admin privileges required', 403);
        }
    }

    /**
     * Require user to be authenticated
     *
     * @throws void Exits with error response if user is not authenticated
     */
    protected static function requireAuthentication(): void {
        if (!Auth::isAuthenticated()) {
            Response::error('Authentication required', 401);
        }
    }

    /**
     * Require user to be the owner of the item or an admin
     *
     * @param array $item The item to check ownership of (must have 'user_id' field)
     * @throws void Exits with error response if user doesn't have access
     */
    protected static function requireOwnershipOrAdmin(array $item): void {
        if (!Auth::isAdmin() && $item['user_id'] != Auth::userId()) {
            Response::error('Access denied', 403);
        }
    }

    /**
     * Require authenticated request with CSRF token
     * Combines authentication check and CSRF validation
     *
     * @throws void Exits with error response if validation fails
     */
    protected static function requireAuthenticatedRequest(): void {
        self::requireAuthentication();
        self::validateCsrf();
    }
}
