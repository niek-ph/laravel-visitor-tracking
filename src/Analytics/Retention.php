<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Carbon\CarbonImmutable;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * How long the raw visitor tracking is kept: the current month plus
 * visitor-tracking.analytics.retention_months full months in UTC. An older month first gets its daily
 * totals (when they are missing), is then archived and is then deleted in batches. The totals stay,
 * and days whose events may already be gone are never counted again.
 */
class Retention
{
    /** The rows per delete. */
    private const int BATCH = 5000;

    public function __construct(
        private readonly DailyTotals $totals,
        private readonly EventArchive $archive,
    ) {}

    /**
     * The months to keep besides the current one, or null to keep everything.
     */
    public function months(): ?int
    {
        $months = config('visitor-tracking.analytics.retention_months');

        return $months === null || $months === '' ? null : max(1, (int) $months);
    }

    /**
     * The UTC start of the oldest month that is kept.
     */
    public function cutoff(?int $months = null): ?CarbonImmutable
    {
        $months ??= $this->months();

        return $months === null ? null : CarbonImmutable::now('UTC')->startOfMonth()->subMonths($months);
    }

    /**
     * The first local date that is surely complete: the day of the cutoff can hold events of the last
     * UTC hours of a month that is already gone. Null when everything is kept.
     */
    public function completeFrom(?int $months = null): ?string
    {
        $cutoff = $this->cutoff($months);

        return $cutoff === null ? null : CarbonImmutable::parse(Days::dateOf($cutoff->toDateTimeString()))->addDay()->toDateString();
    }

    /**
     * The months before the cutoff that still have events, oldest first.
     *
     * @return list<CarbonImmutable>
     */
    public function expiredMonths(int $months): array
    {
        $cutoff = $this->cutoff($months);
        $first = VisitorTracking::$eventModel::query()->where('created_at', '<', $cutoff)->min('created_at');

        if ($cutoff === null || $first === null) {
            return [];
        }

        $expired = [];

        for ($month = CarbonImmutable::parse((string) $first, 'UTC')->startOfMonth(); $month->lessThan($cutoff); $month = $month->addMonth()) {
            $expired[] = $month;
        }

        return $expired;
    }

    /**
     * Gives the local days of a month their daily totals when they have none yet, archives the month
     * when a disk is given, and then removes its events.
     *
     * @return array{events: int, archive: string|null}
     */
    public function pruneMonth(CarbonImmutable $month, ?string $disk): array
    {
        [$from, $to] = self::range($month);

        $first = Days::dateOf($from);
        $last = Days::dateOf(CarbonImmutable::parse($to, 'UTC')->subSecond()->toDateTimeString());

        for ($date = CarbonImmutable::parse($first); $date->toDateString() <= $last; $date = $date->addDay()) {
            if (! $this->totals->hasDay($date->toDateString())) {
                $this->totals->store($date->toDateString());
            }
        }

        $archive = $disk !== null ? $this->archive->export($month, $disk)['path'] : null;
        $events = 0;
        $model = VisitorTracking::$eventModel;

        // In batches, so no delete holds a lock or a transaction for long.
        do {
            $ids = $model::query()
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $to)
                ->limit(self::BATCH)
                ->pluck('id');

            $events += $ids->isEmpty() ? 0 : $model::query()->whereKey($ids)->delete();
        } while ($ids->isNotEmpty());

        return ['events' => $events, 'archive' => $archive];
    }

    /**
     * The visitors that left before the cutoff, as the scope expired() of the visitor model decides:
     * by default those without an account.
     */
    public function pruneVisitors(int $months): int
    {
        $cutoff = $this->cutoff($months);
        $model = VisitorTracking::$visitorModel;
        $deleted = 0;

        do {
            $ids = $model::query()->expired($cutoff)->limit(self::BATCH)->pluck('id');

            $deleted += $ids->isEmpty() ? 0 : $model::query()->whereKey($ids)->delete();
        } while ($ids->isNotEmpty());

        return $deleted;
    }

    /**
     * The UTC start of a month and of the next one, as timestamps for SQL.
     *
     * @return array{0: string, 1: string}
     */
    public static function range(CarbonImmutable $month): array
    {
        $start = $month->utc()->startOfMonth();

        return [$start->toDateTimeString(), $start->addMonth()->toDateTimeString()];
    }
}
