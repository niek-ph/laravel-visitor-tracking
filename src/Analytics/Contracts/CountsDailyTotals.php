<?php

namespace NiekPH\LaravelVisitorTracking\Analytics\Contracts;

use Carbon\CarbonImmutable;

/**
 * Adds totals of its own to a day of the daily totals, such as the products put in a cart. Listed in
 * visitor-tracking.analytics.counters. A row with the same metric and dimension as another is added
 * to it; a dimension longer than 100 characters is cut.
 */
interface CountsDailyTotals
{
    /**
     * @param  CarbonImmutable  $start  the UTC start of the local day
     * @param  CarbonImmutable  $end  the UTC start of the next local day
     * @return iterable<array{metric: string, dimension: string, value: int}>
     */
    public function count(CarbonImmutable $start, CarbonImmutable $end): iterable;
}
