<?php

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use NiekPH\LaravelVisitorTracking\Analytics\VisitorConsent;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;

uses(RefreshDatabase::class);

function pageViewAt(Visitor $visitor, string $at): VisitorEvent
{
    return VisitorEvent::factory()->create(['visitor_id' => $visitor->id, 'name' => 'page_view', 'created_at' => CarbonImmutable::parse($at)]);
}

it('shows the visits of a visitor from the start of the visit in which they allowed statistics, until they withdraw it', function (): void {
    $visitor = Visitor::factory()->create(['is_bot' => false]);
    $consent = resolve(VisitorConsent::class);

    // A first visit without a choice, then a visit in which they allow statistics after a few pages.
    pageViewAt($visitor, '2026-11-20 10:00:00');
    pageViewAt($visitor, '2026-11-23 09:50:00');
    pageViewAt($visitor, '2026-11-23 10:05:00');
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-23 10:10:00'));

    expect($consent->statisticsSince([$visitor->id])[$visitor->id]->toDateTimeString())->toBe('2026-11-23 09:50:00')
        ->and($consent->allowsStatistics($visitor->id))->toBeTrue();

    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-24 10:00:00'), statistics: false);

    expect($consent->statisticsSince([$visitor->id]))->toBe([])
        ->and($consent->allowsStatistics($visitor->id))->toBeFalse();
});

it('starts again at the next consent after a withdrawal', function (): void {
    $visitor = Visitor::factory()->create(['is_bot' => false]);
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-20 10:00:00'));
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-21 10:00:00'), statistics: false);
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-22 10:00:00'));
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-23 10:00:00'));

    expect(resolve(VisitorConsent::class)->statisticsSince([$visitor->id])[$visitor->id]->toDateTimeString())->toBe('2026-11-22 10:00:00');
});

it('shows everything of a bot, which is no person', function (): void {
    $bot = Visitor::factory()->create(['is_bot' => true]);

    expect(resolve(VisitorConsent::class)->statisticsSince([$bot->id]))->toHaveKey($bot->id);
});

it('limits a query to the events that may show one by one', function (): void {
    $visitor = Visitor::factory()->create(['is_bot' => false]);
    $before = pageViewAt($visitor, '2026-11-20 10:00:00');
    recordCookieConsent($visitor, CarbonImmutable::parse('2026-11-23 10:00:00'));
    $after = pageViewAt($visitor, '2026-11-23 10:05:00');
    $other = pageViewAt(Visitor::factory()->create(['is_bot' => false]), '2026-11-23 10:05:00');

    $since = resolve(VisitorConsent::class)->statisticsSince([$visitor->id, $other->visitor_id]);
    $shown = VisitorEvent::query()->where('name', 'page_view')->tap(fn ($query) => VisitorConsent::constrain($query, $since))->pluck('id')->all();

    expect($shown)->toBe([$after->id])
        ->and($shown)->not->toContain($before->id, $other->id)
        ->and(VisitorEvent::query()->tap(fn ($query) => VisitorConsent::constrain($query, []))->count())->toBe(0);
});

it('finds visitors by their latest choice', function (): void {
    $allowed = Visitor::factory()->create();
    recordCookieConsent($allowed, now()->subDay(), marketing: true);
    $withdrawn = Visitor::factory()->create();
    recordCookieConsent($withdrawn, now()->subDays(2));
    recordCookieConsent($withdrawn, now()->subDay(), statistics: false);
    $undecided = Visitor::factory()->create();

    expect(Visitor::query()->withStatisticsConsent()->pluck('id')->all())->toBe([$allowed->id])
        ->and(Visitor::query()->withoutStatisticsConsent()->pluck('id')->sort()->values()->all())->toBe([$withdrawn->id, $undecided->id])
        ->and(Visitor::query()->withMarketingConsent()->pluck('id')->all())->toBe([$allowed->id])
        ->and(Visitor::query()->withConsentChoice()->pluck('id')->sort()->values()->all())->toBe([$allowed->id, $withdrawn->id]);
});

it('counts a choice in a region without the duty to ask as consent', function (): void {
    $visitor = Visitor::factory()->create(['is_bot' => false]);
    VisitorEvent::factory()->create([
        'visitor_id' => $visitor->id,
        'name' => 'cookie_consent',
        'data' => ['statistics' => false, 'marketing' => false, 'required_in_region' => false],
        'created_at' => now()->subDay(),
    ]);

    expect(Visitor::query()->withStatisticsConsent()->pluck('id')->all())->toBe([$visitor->id])
        ->and(resolve(VisitorConsent::class)->allowsStatistics($visitor->id))->toBeTrue();
});
