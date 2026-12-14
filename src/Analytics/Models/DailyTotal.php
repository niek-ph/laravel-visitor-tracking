<?php

namespace NiekPH\LaravelVisitorTracking\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use NiekPH\LaravelVisitorTracking\Models\Concerns\UsesConfiguredIdType;

/**
 * One total of one local day of the visitor tracking, such as the new visitors on a phone or the page
 * views of a path (DailyTotals).
 *
 * @property string $date
 * @property string $metric
 * @property string $dimension
 * @property int $value
 */
class DailyTotal extends Model
{
    use UsesConfiguredIdType;

    public $timestamps = false;

    protected $fillable = ['date', 'metric', 'dimension', 'value'];

    public function getTable(): string
    {
        return config('visitor-tracking.analytics.tables.daily_totals', 'visitor_daily_totals');
    }

    public function getConnectionName()
    {
        return config('visitor-tracking.database.connection');
    }

    protected function casts(): array
    {
        return [
            'value' => 'integer',
        ];
    }
}
