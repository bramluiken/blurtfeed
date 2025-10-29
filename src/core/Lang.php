<?php

namespace BlurtFeed\Core;

class Lang {
    private static $translations = [];
    private static $loaded = false;

    /**
     * Load translations from language file
     */
    public static function load(string $lang = 'nl'): void {
        if (self::$loaded) {
            return;
        }

        $langFile = __DIR__ . '/../../lang/' . $lang . '.php';

        if (file_exists($langFile)) {
            self::$translations = require $langFile;
            self::$loaded = true;
        } else {
            // Fallback to empty array if file doesn't exist
            self::$translations = [];
            self::$loaded = true;
        }
    }

    /**
     * Get a translation by key
     * Supports nested keys using dot notation: 'ui.feed'
     * Supports placeholders: __('ui.replies', ['count' => 5])
     *
     * @param string $key Translation key
     * @param array $replace Associative array of placeholder replacements
     * @return string Translated text or key if not found
     */
    public static function get(string $key, array $replace = []): string {
        if (!self::$loaded) {
            self::load();
        }

        // Support nested keys like 'ui.feed'
        $keys = explode('.', $key);
        $value = self::$translations;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                // Return key if translation not found
                return $key;
            }
        }

        // If final value is not a string, return key
        if (!is_string($value)) {
            return $key;
        }

        // Replace placeholders like :count, :name, etc.
        if (!empty($replace)) {
            foreach ($replace as $placeholder => $replacement) {
                $value = str_replace(':' . $placeholder, $replacement, $value);
            }
        }

        return $value;
    }
}

/**
 * Helper function for translations
 * Usage: __('ui.feed') or __('ui.replies', ['count' => 5])
 */
function __(string $key, array $replace = []): string {
    return Lang::get($key, $replace);
}
