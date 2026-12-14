<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use NiekPH\LaravelVisitorTracking\Analytics\Models\DailyTotal;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * The daily totals of the visitor tracking. visitor-tracking:rollup stores them per local day (Days);
 * an overview reads the stored days and counts only today live, with the same counts. Old raw events
 * can go later (visitor-tracking:prune); their totals stay.
 *
 * @phpstan-type Row array{metric: string, dimension: string, value: int}
 */
class DailyTotals
{
    /** New human visitors that day. */
    public const string VISITORS = 'visitors';

    /** New bot visitors that day. */
    public const string BOTS = 'bots';

    /** Events that day, per event name. */
    public const string EVENTS = 'events';

    /** Page views that day, per path (self::pathOf()). */
    public const string PAGE_VIEWS = 'pages';

    /** The visitors that viewed a path that day, per path. */
    public const string PAGE_VISITORS = 'pages.visitors';

    /**
     * The columns of new human visitors that are counted per value, as metric "visitors.<column>".
     */
    public const array BREAKDOWNS = ['device', 'browser', 'geo_country', 'platform'];

    /** The length of the column dimension. */
    public const int DIMENSION_LENGTH = 100;

    /** The rows per insert: a day has a row per visited path, and a database binds a limited number of values. */
    private const int INSERT_BATCH = 500;

    private const int TODAY_CACHE_SECONDS = 300;

    /**
     * @var list<Row>|null
     */
    private ?array $today = null;

    /**
     * @return class-string<DailyTotal>
     */
    public static function model(): string
    {
        return config('visitor-tracking.analytics.models.daily_total', DailyTotal::class);
    }

    /**
     * @return EloquentBuilder<DailyTotal>
     */
    public static function query(): EloquentBuilder
    {
        return self::model()::query();
    }

    public static function breakdown(string $column): string
    {
        return self::VISITORS.'.'.$column;
    }

    /**
     * The path of a tracked url as it is counted: without the query string and a trailing slash, and
     * decoded. "https://example.com/blog/first-post?ref=x" is "/blog/first-post". Null for a url that
     * cannot be read.
     */
    public static function pathOf(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        if ($path === false) {
            return null;
        }

        $path = '/'.trim((string) $path, '/');
        $decoded = rawurldecode($path);

        // A path with bytes that are no UTF-8 (%FF) stays encoded; the database only takes UTF-8.
        return Str::limit(mb_check_encoding($decoded, 'UTF-8') ? $decoded : $path, self::DIMENSION_LENGTH, '');
    }

    /**
     * Today's totals, counted live with the same counts as the stored days. Cached for a few minutes.
     *
     * @return list<Row>
     */
    public function today(): array
    {
        return $this->today ??= Cache::remember(
            'visitor-tracking.daily-totals.today',
            self::TODAY_CACHE_SECONDS,
            fn (): array => $this->countFor(Days::today()),
        );
    }

    /**
     * The totals of one local day, counted from the raw visitors and events and by the counters of the
     * site. Totals of zero are left out.
     *
     * @return list<Row>
     */
    public function countFor(string $date): array
    {
        [$start, $end] = Days::range($date);
        $visitors = fn (): Builder => VisitorTracking::$visitorModel::query()->toBase()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);

        $rows = [];
        $byBot = $visitors()->selectRaw('is_bot, count(*) as total')->groupBy('is_bot')->get();
        $rows[] = self::row(self::VISITORS, '', (int) $byBot->reject(fn (object $row): bool => (bool) $row->is_bot)->sum('total'));
        $rows[] = self::row(self::BOTS, '', (int) $byBot->filter(fn (object $row): bool => (bool) $row->is_bot)->sum('total'));

        foreach (self::BREAKDOWNS as $column) {
            $visitors()
                ->where(fn (Builder $human): Builder => $human->where('is_bot', false)->orWhereNull('is_bot'))
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->selectRaw("{$column} as value, count(*) as total")
                ->groupBy($column)
                ->get()
                ->each(function (object $row) use (&$rows, $column): void {
                    $rows[] = self::row(self::breakdown($column), (string) $row->value, (int) $row->total);
                });
        }

        VisitorTracking::$eventModel::query()->toBase()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->selectRaw('name, count(*) as total')
            ->groupBy('name')
            ->get()
            ->each(function (object $row) use (&$rows): void {
                $rows[] = self::row(self::EVENTS, (string) $row->name, (int) $row->total);
            });

        array_push($rows, ...$this->pageRows($start, $end));

        foreach ((array) config('visitor-tracking.analytics.counters', []) as $counter) {
            foreach (app($counter)->count($start, $end) as $row) {
                $rows[] = self::row($row['metric'], $row['dimension'], (int) $row['value']);
            }
        }

        // One row per metric and dimension, also when a long name was cut to the same 100 characters.
        return collect($rows)
            ->filter(fn (array $row): bool => $row['value'] > 0)
            ->groupBy(fn (array $row): string => $row['metric']."\0".$row['dimension'])
            ->map(fn (Collection $same): array => [...$same->first(), 'value' => (int) $same->sum('value')])
            ->values()
            ->all();
    }

    /**
     * Counts one local day again and replaces its stored totals.
     */
    public function store(string $date): int
    {
        $rows = $this->countFor($date);
        $model = self::model();

        DB::connection(new $model()->getConnectionName())->transaction(function () use ($date, $rows): void {
            self::query()->where('date', $date)->delete();

            foreach (array_chunk($rows, self::INSERT_BATCH) as $batch) {
                // A bulk insert skips the model, so a uuid or ulid key is made here.
                self::query()->insert(array_map(fn (array $row): array => array_filter(
                    ['id' => VisitorTracking::newId(), ...$row, 'date' => $date],
                    fn (mixed $value, string $column): bool => $column !== 'id' || $value !== null,
                    ARRAY_FILTER_USE_BOTH,
                ), $batch));
            }
        });

        return count($rows);
    }

    /**
     * Whether a local day has stored totals.
     */
    public function hasDay(string $date): bool
    {
        return self::query()->where('date', $date)->exists();
    }

    /**
     * The first local day with raw visitors or events, for a first fill of the totals.
     */
    public function firstDate(): ?string
    {
        $first = collect([
            VisitorTracking::$visitorModel::query()->min('created_at'),
            VisitorTracking::$eventModel::query()->min('created_at'),
        ])->filter()->min();

        return $first !== null ? Days::dateOf((string) $first) : null;
    }

    /**
     * The first local date (Y-m-d) with a stored total of one metric, or null without any.
     */
    public function firstStoredDate(string $metric): ?string
    {
        $first = self::query()->where('metric', $metric)->min('date');

        return $first !== null ? Str::substr((string) $first, 0, 10) : null;
    }

    /**
     * The value per local date for one metric and dimension: stored days from the totals, today
     * counted live.
     *
     * @param  list<string>  $dates
     * @return array<string, int>
     */
    public function perDay(string $metric, string $dimension, array $dates): array
    {
        $stored = self::query()
            ->where('metric', $metric)
            ->where('dimension', $dimension)
            ->whereIn('date', $dates)
            ->pluck('value', 'date')
            ->mapWithKeys(fn (mixed $value, mixed $date): array => [Str::substr((string) $date, 0, 10) => (int) $value]);

        $today = Days::today();

        return collect($dates)->mapWithKeys(fn (string $date): array => [
            $date => $date === $today ? $this->valueIn($this->today(), $metric, $dimension) : (int) $stored->get($date, 0),
        ])->all();
    }

    /**
     * The sum per dimension of one metric over the local days from $from to $until, both included
     * (null: no limit): stored days from the totals, today counted live when it is in the range.
     *
     * @return Collection<string, int>
     */
    public function sumPerDimension(string $metric, ?string $from = null, ?string $until = null): Collection
    {
        $today = Days::today();
        $sums = $this->storedSumPerDimension($metric, $from, $until !== null && $until < $today ? $until : CarbonImmutable::parse($today)->subDay()->toDateString());

        if (($from === null || $from <= $today) && ($until === null || $until >= $today)) {
            foreach ($this->today() as $row) {
                if ($row['metric'] === $metric) {
                    $sums->put($row['dimension'], (int) $sums->get($row['dimension'], 0) + $row['value']);
                }
            }
        }

        return $sums;
    }

    /**
     * The sum per dimension of one metric over the stored local days from $from to $until, both
     * included (null: no limit), without today's live counts.
     *
     * @return Collection<string, int>
     */
    public function storedSumPerDimension(string $metric, ?string $from, ?string $until): Collection
    {
        return self::query()
            ->toBase()
            ->where('metric', $metric)
            ->when($from !== null, fn (Builder $query) => $query->where('date', '>=', $from))
            ->when($until !== null, fn (Builder $query) => $query->where('date', '<=', $until))
            ->selectRaw('dimension, sum(value) as total')
            ->groupBy('dimension')
            ->pluck('total', 'dimension')
            ->map(fn (mixed $total): int => (int) $total);
    }

    /**
     * The page views and the visitors per path. Addresses that differ only in their query string are
     * the same page.
     *
     * @return list<Row>
     */
    private function pageRows(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $views = [];
        $visitors = [];

        VisitorTracking::$eventModel::query()->toBase()
            ->where('name', 'page_view')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->whereNotNull('url')
            ->selectRaw('url, visitor_id, count(*) as total')
            ->groupBy('url', 'visitor_id')
            ->get()
            ->each(function (object $row) use (&$views, &$visitors): void {
                $path = self::pathOf((string) $row->url);

                if ($path === null) {
                    return;
                }

                $views[$path] = ($views[$path] ?? 0) + (int) $row->total;
                $visitors[$path][$row->visitor_id] = true;
            });

        $rows = [];

        foreach ($views as $path => $total) {
            $rows[] = self::row(self::PAGE_VIEWS, $path, $total);
            $rows[] = self::row(self::PAGE_VISITORS, $path, count($visitors[$path]));
        }

        return $rows;
    }

    /**
     * @param  list<Row>  $rows
     */
    private function valueIn(array $rows, string $metric, string $dimension): int
    {
        foreach ($rows as $row) {
            if ($row['metric'] === $metric && $row['dimension'] === $dimension) {
                return $row['value'];
            }
        }

        return 0;
    }

    /**
     * @return Row
     */
    private static function row(string $metric, string $dimension, int $value): array
    {
        return ['metric' => $metric, 'dimension' => Str::limit($dimension, self::DIMENSION_LENGTH, ''), 'value' => $value];
    }
}
