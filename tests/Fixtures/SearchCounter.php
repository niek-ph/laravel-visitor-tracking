<?php

namespace NiekPH\LaravelVisitorTracking\Tests\Fixtures;

use Carbon\CarbonImmutable;
use NiekPH\LaravelVisitorTracking\Analytics\Contracts\CountsDailyTotals;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;

/**
 * A counter of a site: the searches per term.
 */
class SearchCounter implements CountsDailyTotals
{
    public function count(CarbonImmutable $start, CarbonImmutable $end): iterable
    {
        foreach (VisitorEvent::query()->where('name', 'search')->where('created_at', '>=', $start)->where('created_at', '<', $end)->get() as $event) {
            yield ['metric' => 'searches', 'dimension' => (string) $event->data['query'], 'value' => 1];
        }
    }
}
