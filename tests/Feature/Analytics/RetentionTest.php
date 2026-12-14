<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use NiekPH\LaravelVisitorTracking\Analytics\Models\DailyTotal;
use NiekPH\LaravelVisitorTracking\Analytics\RetentionOverview;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\User;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\VisitorWithCart;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // With 13 months, the oldest month kept is October 2025.
    Date::setTestNow(Date::parse('2026-11-24 12:00:00', 'UTC'));
    config(['visitor-tracking.analytics.retention_months' => 13]);
});

afterEach(function (): void {
    VisitorTracking::useVisitorModel(Visitor::class);
});

function eventAt(Visitor $visitor, string $at, array $attributes = []): VisitorEvent
{
    return VisitorEvent::factory()->create([
        'visitor_id' => $visitor->id,
        'name' => 'page_view',
        'url' => 'https://example.com/product/dress?utm_source=mail&email=someone%40example.com',
        'data' => [],
        'created_at' => Date::parse($at),
        ...$attributes,
    ]);
}

it('archives and removes the months before the retention, and keeps their daily totals', function (): void {
    Storage::fake('archive');
    config(['visitor-tracking.analytics.archive_disk' => 'archive']);
    $visitor = Visitor::factory()->create(['updated_at' => Date::parse('2026-11-20 10:00:00')]);
    eventAt($visitor, '2025-09-15 10:00:00');
    eventAt($visitor, '2025-09-15 11:00:00', ['name' => 'sign_up']);
    $kept = eventAt($visitor, '2025-10-05 10:00:00');
    $recent = eventAt($visitor, '2026-11-20 10:00:00');

    $this->artisan('visitor-tracking:prune', ['--force' => true])->assertSuccessful();

    expect(VisitorEvent::query()->pluck('id')->sort()->values()->all())->toEqual([$kept->id, $recent->id])
        // The totals of the removed days were filled in before the events went.
        ->and(DailyTotal::query()->where('date', '2025-09-15')->where('metric', 'events')->pluck('value', 'dimension')->all())
        ->toEqual(['page_view' => 1, 'sign_up' => 1]);

    $rows = array_map(str_getcsv(...), explode("\n", trim(gzdecode(Storage::disk('archive')->get('visitor-events/2025-09.csv.gz')))));

    // Anonymous: a number per visitor, the path without the query string, no ip or tag.
    expect($rows[0])->toBe(['visitor', 'name', 'path', 'data', 'created_at'])
        ->and($rows)->toHaveCount(3)
        ->and(array_column(array_slice($rows, 1), 0))->toBe(['1', '1'])
        ->and(array_column(array_slice($rows, 1), 2))->toBe(['/product/dress', '/product/dress'])
        ->and(implode("\n", array_merge(...$rows)))->not->toContain('someone', $visitor->tag);
});

it('stops without an archive disk, unless it may go without an archive', function (): void {
    eventAt(Visitor::factory()->create(), '2025-09-15 10:00:00');

    $this->artisan('visitor-tracking:prune', ['--force' => true])->assertFailed();
    expect(VisitorEvent::query()->count())->toBe(1);

    $this->artisan('visitor-tracking:prune', ['--force' => true, '--without-archive' => true])->assertSuccessful();
    expect(VisitorEvent::query()->count())->toBe(0);
});

it('removes nothing without a retention', function (): void {
    config(['visitor-tracking.analytics.retention_months' => null]);
    eventAt(Visitor::factory()->create(['updated_at' => Date::parse('2020-01-01')]), '2020-01-01 10:00:00');

    $this->artisan('visitor-tracking:prune', ['--force' => true, '--without-archive' => true])->assertSuccessful();

    expect(VisitorEvent::query()->count())->toBe(1)
        ->and(Visitor::query()->count())->toBe(1);
});

it('removes the visitors that left before the retention, unless they have an account', function (): void {
    $gone = Visitor::factory()->create(['updated_at' => Date::parse('2025-06-01 10:00:00')]);
    $withAccount = Visitor::factory()->create(['updated_at' => Date::parse('2025-06-01 10:00:00'), 'user_id' => User::query()->create(['name' => 'A'])->id]);
    $recent = Visitor::factory()->create(['updated_at' => Date::parse('2025-10-02 10:00:00')]);

    $this->artisan('visitor-tracking:prune', ['--force' => true, '--without-archive' => true])->assertSuccessful();

    expect(Visitor::query()->pluck('id')->sort()->values()->all())->toEqual([$withAccount->id, $recent->id])
        ->and(Visitor::query()->whereKey($gone->id)->exists())->toBeFalse();
});

it('keeps the visitors that the visitor model of the site keeps', function (): void {
    VisitorTracking::useVisitorModel(VisitorWithCart::class);
    $kept = Visitor::factory()->create(['updated_at' => Date::parse('2025-06-01 10:00:00'), 'device' => 'tablet']);
    Visitor::factory()->create(['updated_at' => Date::parse('2025-06-01 10:00:00'), 'device' => 'desktop']);

    $this->artisan('visitor-tracking:prune', ['--force' => true, '--without-archive' => true])->assertSuccessful();

    expect(Visitor::query()->pluck('id')->all())->toEqual([$kept->id]);
});

it('does not count a day before the retention again once it has its totals', function (): void {
    $visitor = Visitor::factory()->create(['created_at' => Date::parse('2026-11-01 10:00:00')]);
    eventAt($visitor, '2025-09-15 10:00:00');
    eventAt($visitor, '2025-10-15 10:00:00');
    $this->artisan('visitor-tracking:rollup')->assertSuccessful();

    // The events go, as visitor-tracking:prune does with a month before the retention.
    VisitorEvent::query()->delete();
    $this->artisan('visitor-tracking:rollup', ['--from' => '2025-09-01'])->assertSuccessful();

    expect(DailyTotal::query()->where('date', '2025-09-15')->value('value'))->toBe(1)
        // 15 October is within the retention, so it is counted again.
        ->and(DailyTotal::query()->where('date', '2025-10-15')->exists())->toBeFalse();
});

it('tells the terms the cleanups keep', function (): void {
    config(['visitor-tracking.analytics.archive_disk' => 'archive', 'visitor-tracking.consent.record_retention_months' => 36]);

    expect(resolve(RetentionOverview::class)->toArray())->toMatchArray([
        'events' => ['months' => 13, 'kept_from' => '2025-10-01', 'archived' => true],
        'visitors' => ['months' => 13, 'inactive_before' => '2025-10-01'],
        'consent_records' => ['months' => 36],
        'without_consent' => ['hours' => 24],
    ]);
});
