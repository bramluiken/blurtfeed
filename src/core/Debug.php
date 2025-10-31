<?php

namespace BlurtFeed\Core;

/**
 * Debug Helper
 *
 * Provides debug utilities controlled by the 'debug' config setting
 */
class Debug
{
    private static ?bool $enabled = null;

    /**
     * Check if debug mode is enabled
     */
    public static function isEnabled(): bool
    {
        if (self::$enabled === null) {
            $config = require __DIR__ . '/../../config.php';
            self::$enabled = $config['debug'] ?? false;
        }
        return self::$enabled;
    }

    /**
     * Initialize PHP error reporting based on debug mode
     */
    public static function init(): void
    {
        if (self::isEnabled()) {
            // Show all errors in debug mode
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
            ini_set('display_startup_errors', '1');
        } else {
            // Hide errors in production
            error_reporting(E_ALL);
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
        }
    }

    /**
     * Log a debug message to error log (only in debug mode)
     */
    public static function log(string $message, mixed $data = null): void
    {
        if (!self::isEnabled()) {
            return;
        }

        $output = '[DEBUG] ' . $message;
        if ($data !== null) {
            $output .= ': ' . print_r($data, true);
        }

        error_log($output);
    }

    /**
     * Dump variable and continue (only in debug mode)
     */
    public static function dump(mixed $var, string $label = ''): void
    {
        if (!self::isEnabled()) {
            return;
        }

        echo '<pre style="background: #f4f4f4; border: 1px solid #ddd; padding: 10px; margin: 10px 0;">';
        if ($label) {
            echo '<strong>' . htmlspecialchars($label) . ':</strong><br>';
        }
        var_dump($var);
        echo '</pre>';
    }

    /**
     * Dump variable and die (only in debug mode, otherwise just return)
     */
    public static function dd(mixed $var, string $label = ''): never
    {
        self::dump($var, $label);
        if (self::isEnabled()) {
            exit(1);
        }
        exit(0);
    }

    /**
     * Get JavaScript debug flag for console logging
     */
    public static function getJsFlag(): string
    {
        return self::isEnabled() ? 'true' : 'false';
    }
}
