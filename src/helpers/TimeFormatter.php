<?php

namespace BlurtFeed\Helpers;

class TimeFormatter {
    /**
     * Format a timestamp into a human-readable relative time string
     *
     * @param string $timestamp The timestamp to format
     * @return string The formatted time string
     */
    public static function formatRelative(string $timestamp): string {
        $time = strtotime($timestamp);
        $diff = time() - $time;

        if ($diff < 60) {
            return __('time.just_now');
        } elseif ($diff < 3600) {
            $mins = (int) floor($diff / 60);
            return $mins === 1 ? __('time.minute_ago', ['count' => $mins]) : __('time.minutes_ago', ['count' => $mins]);
        } elseif ($diff < 86400) {
            $hours = (int) floor($diff / 3600);
            return $hours === 1 ? __('time.hour_ago', ['count' => $hours]) : __('time.hours_ago', ['count' => $hours]);
        } elseif ($diff < 604800) {
            $days = (int) floor($diff / 86400);
            return $days === 1 ? __('time.day_ago', ['count' => $days]) : __('time.days_ago', ['count' => $days]);
        } else {
            return date('M j, Y', $time);
        }
    }
}
