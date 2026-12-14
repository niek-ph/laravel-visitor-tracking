<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

/**
 * How long a cookie or storage key lasts, in words, in the language of the request.
 */
final class Duration
{
    public static function minutes(int $minutes): string
    {
        if ($minutes % 60 === 0) {
            return self::hours(intdiv($minutes, 60));
        }

        return trans_choice('visitor-tracking::consent.durations.minutes', $minutes);
    }

    public static function hours(int $hours): string
    {
        return trans_choice('visitor-tracking::consent.durations.hours', $hours);
    }

    /**
     * A year of days reads as 12 months.
     */
    public static function days(int $days): string
    {
        if ($days === 365) {
            return self::months(12);
        }

        return trans_choice('visitor-tracking::consent.durations.days', $days);
    }

    public static function seconds(int $seconds): string
    {
        return self::days(intdiv($seconds, 86400));
    }

    public static function months(int $months): string
    {
        return trans_choice('visitor-tracking::consent.durations.months', $months);
    }

    public static function years(int $years): string
    {
        return trans_choice('visitor-tracking::consent.durations.years', $years);
    }

    /**
     * "Up to 13 months": the longest a key lasts.
     */
    public static function upTo(string $duration): string
    {
        return __('visitor-tracking::consent.durations.up_to', ['duration' => $duration]);
    }

    public static function session(): string
    {
        return __('visitor-tracking::consent.durations.session');
    }

    public static function untilCleared(): string
    {
        return __('visitor-tracking::consent.durations.until_cleared');
    }
}
