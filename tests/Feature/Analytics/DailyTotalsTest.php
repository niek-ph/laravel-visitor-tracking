<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use NiekPH\LaravelVisitorTracking\Analytics\DailyTotals;
use NiekPH\LaravelVisitorTracking\Analytics\Models\DailyTotal;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\SearchCounter;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Date::setTestNow(Date::parse('2026-06-15 12:00:00', 'UTC'));
    config(['visitor-tracking.analytics.timezone' => 'Europe/Berlin']);
});

/**
 * The stored totals of one day as "metric|dimension" => value.
 *
 * @return array<string, int>
 */
function storedTotals(string $date): array
{
    return DailyTotal::query()
        ->where('date', $date)
        ->get()
        ->mapWithKeys(fn (DailyTotal $total): array => [$total->metric.'|'.$total->dimension => $total->value])
        ->sortKeys()
        ->all();
}

it('stores the totals of each day in the configured time zone', function (): void {
    // 21:30 UTC is 23:30 in Berlin on 14 June; 22:30 UTC is already 00:30 on 15 June.
    $late = Visitor::factory()->create(['created_at' => Date::parse('2026-06-14 21:30:00'), 'is_bot' => false, 'device' => 'smartphone', 'geo_country' => 'NL', 'browser' => 'Safari', 'platform' => 'iOS']);
    Visitor::factory()->create(['created_at' => Date::parse('2026-06-14 22:30:00'), 'is_bot' => false, 'device' => 'desktop', 'geo_country' => 'BE', 'browser' => 'Chrome', 'platform' => 'Windows']);
    Visitor::factory()->create(['created_at' => Date::parse('2026-06-14 10:00:00'), 'is_bot' => true, 'device' => 'desktop', 'geo_country' => 'US']);
    VisitorEvent::factory()->count(2)->create(['visitor_id' => $late->id, 'name' => 'page_view', 'url' => 'https://example.com/blog/?ref=x', 'created_at' => Date::parse('2026-06-14 21:40:00')]);
    VisitorEvent::factory()->create(['visitor_id' => $late->id, 'name' => 'sign_up', 'created_at' => Date::parse('2026-06-14 21:45:00')]);

    $this->artisan('visitor-tracking:rollup', ['--from' => '2026-06-14'])->assertSuccessful();

    // Bots count as bots and stay out of the breakdowns.
    expect(storedTotals('2026-06-14'))->toEqual([
        'bots|' => 1,
        'events|page_view' => 2,
        'events|sign_up' => 1,
        'pages.visitors|/blog' => 1,
        'pages|/blog' => 2,
        'visitors.browser|Safari' => 1,
        'visitors.device|smartphone' => 1,
        'visitors.geo_country|NL' => 1,
        'visitors.platform|iOS' => 1,
        'visitors|' => 1,
    ])->and(storedTotals('2026-06-15'))->toEqual([
        'visitors.browser|Chrome' => 1,
        'visitors.device|desktop' => 1,
        'visitors.geo_country|BE' => 1,
        'visitors.platform|Windows' => 1,
        'visitors|' => 1,
    ]);
});

it('adds the totals of the counters of the site', function (): void {
    config(['visitor-tracking.analytics.counters' => [SearchCounter::class]]);
    VisitorEvent::factory()->count(2)->create(['name' => 'search', 'data' => ['query' => 'red dress'], 'created_at' => Date::parse('2026-06-14 10:00:00')]);

    $this->artisan('visitor-tracking:rollup', ['--from' => '2026-06-14'])->assertSuccessful();

    expect(storedTotals('2026-06-14'))->toHaveKey('searches|red dress', 2);
});

it('counts the last days again and replaces their totals, and keeps the older days', function (): void {
    $visitor = Visitor::factory()->create(['created_at' => Date::parse('2026-06-01 10:00:00'), 'is_bot' => false]);
    VisitorEvent::factory()->create(['visitor_id' => $visitor->id, 'name' => 'page_view', 'url' => 'https://example.com/', 'created_at' => Date::parse('2026-06-10 10:00:00')]);
    $this->artisan('visitor-tracking:rollup')->assertSuccessful();

    // Without totals yet, every day since the first visitor is counted.
    expect(DailyTotal::query()->distinct()->pluck('date')->map(fn (mixed $date): string => substr((string) $date, 0, 10))->sort()->values()->all())
        ->toBe(['2026-06-01', '2026-06-10']);

    VisitorEvent::query()->delete();
    VisitorEvent::factory()->create(['visitor_id' => $visitor->id, 'name' => 'sign_up', 'created_at' => Date::parse('2026-06-15 09:00:00')]);
    $this->artisan('visitor-tracking:rollup')->assertSuccessful();

    expect(storedTotals('2026-06-15'))->toBe(['events|sign_up' => 1])
        // Only today and yesterday are counted again: 10 June keeps its totals.
        ->and(storedTotals('2026-06-10'))->toHaveKey('events|page_view', 1);
});

it('reads stored days and counts today live', function (): void {
    VisitorEvent::factory()->create(['name' => 'sign_up', 'created_at' => Date::parse('2026-06-13 10:00:00')]);
    $this->artisan('visitor-tracking:rollup', ['--from' => '2026-06-13'])->assertSuccessful();
    VisitorEvent::factory()->count(2)->create(['name' => 'sign_up', 'created_at' => Date::parse('2026-06-15 10:00:00')]);

    $totals = resolve(DailyTotals::class);

    expect($totals->perDay(DailyTotals::EVENTS, 'sign_up', ['2026-06-13', '2026-06-14', '2026-06-15']))
        ->toBe(['2026-06-13' => 1, '2026-06-14' => 0, '2026-06-15' => 2])
        ->and($totals->sumPerDimension(DailyTotals::EVENTS)->get('sign_up'))->toBe(3)
        ->and($totals->sumPerDimension(DailyTotals::EVENTS, until: '2026-06-14')->get('sign_up'))->toBe(1)
        ->and($totals->firstStoredDate(DailyTotals::EVENTS))->toBe('2026-06-13');
});

it('counts a path as it is read', function (?string $path, string $url): void {
    expect(DailyTotals::pathOf($url))->toBe($path);
})->with([
    'without query and trailing slash' => ['/blog/first-post', 'https://example.com/blog/first-post/?ref=x'],
    'decoded' => ['/café', 'https://example.com/caf%C3%A9'],
    'bytes that are no UTF-8 stay encoded' => ['/%FF', 'https://example.com/%FF'],
    'the home page' => ['/', 'https://example.com'],
]);
