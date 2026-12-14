<?php

namespace NiekPH\LaravelVisitorTracking\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use NiekPH\LaravelVisitorTracking\Analytics\DailyTotals;
use NiekPH\LaravelVisitorTracking\Analytics\Days;
use NiekPH\LaravelVisitorTracking\Analytics\Retention;

class RollupCommand extends Command
{
    protected $signature = 'visitor-tracking:rollup
        {--days=2 : The last days to count again, today included}
        {--from= : Count again from this date (Y-m-d) up to today}';

    protected $description = 'Count the visitors and events per day into the daily totals';

    /**
     * Without totals yet, every day since the first visitor or event is counted once. A day before the
     * retention keeps the totals it has: its events may already be archived and gone.
     */
    public function handle(DailyTotals $totals, Retention $retention): int
    {
        $today = Days::today();
        $completeFrom = $retention->completeFrom();
        $from = $this->option('from');

        if (! is_string($from) || $from === '') {
            $from = DailyTotals::query()->exists()
                ? CarbonImmutable::parse($today)->subDays(max(1, (int) $this->option('days')) - 1)->toDateString()
                : ($totals->firstDate() ?? $today);
        }

        $days = 0;

        for ($date = CarbonImmutable::parse($from); $date->toDateString() <= $today; $date = $date->addDay()) {
            if ($completeFrom !== null && $date->toDateString() < $completeFrom && $totals->hasDay($date->toDateString())) {
                continue;
            }

            $totals->store($date->toDateString());
            $days++;
        }

        $this->components->info("Counted {$days} ".($days === 1 ? 'day' : 'days')." from {$from}.");

        return self::SUCCESS;
    }
}
