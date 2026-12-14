<?php

namespace NiekPH\LaravelVisitorTracking\Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use NiekPH\LaravelVisitorTracking\Models\Visitor;

/**
 * A visitor model of a site that keeps visitors with something it stores for them, here a tablet.
 */
class VisitorWithCart extends Visitor
{
    public function scopeExpired(Builder $query, \DateTimeInterface $before): void
    {
        parent::scopeExpired($query, $before);

        $query->where('device', '!=', 'tablet');
    }
}
