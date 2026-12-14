<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Carbon\CarbonImmutable;

/**
 * Calendar days in the time zone of the daily totals (visitor-tracking.analytics.timezone, else the
 * time zone of the app) for timestamps that are stored in UTC.
 */
final class Days
{
    public static function timezone(): string
    {
        return (string) (config('visitor-tracking.analytics.timezone') ?? config('app.timezone') ?? 'UTC');
    }

    /**
     * The UTC start and end of a local date (Y-m-d).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function range(string $date): array
    {
        $start = CarbonImmutable::parse($date, self::timezone())->startOfDay();

        return [$start->utc(), $start->addDay()->utc()];
    }

    /**
     * The local date (Y-m-d) of a UTC timestamp.
     */
    public static function dateOf(string $utcTimestamp): string
    {
        return CarbonImmutable::parse($utcTimestamp, 'UTC')->setTimezone(self::timezone())->toDateString();
    }

    /**
     * Today's local date (Y-m-d).
     */
    public static function today(): string
    {
        return CarbonImmutable::now(self::timezone())->toDateString();
    }
}
