<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use NiekPH\LaravelVisitorTracking\Analytics\Minimization;
use NiekPH\LaravelVisitorTracking\Analytics\TrafficSource;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Date::setTestNow(Date::parse('2026-11-27 06:00:00', 'UTC'));
});

/**
 * A person seen two days ago, with an IP address and a browser, and a page view from an ad.
 *
 * @return array{0: Visitor, 1: VisitorEvent}
 */
function visitorFromAnAd(array $attributes = []): array
{
    $visitor = Visitor::factory()->create([
        'is_bot' => false,
        'ip_address' => '192.168.1.0',
        'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)',
        'device' => 'smartphone',
        'geo_country' => 'NL',
        'created_at' => Date::now()->subDays(2),
        ...$attributes,
    ]);

    $event = VisitorEvent::factory()->create([
        'visitor_id' => $visitor->id,
        'name' => 'page_view',
        'url' => 'https://example.com/product/dress?utm_source=facebook&fbclid=IwAR123abc&_kx=abc.XyZ&size=110#reviews',
        'data' => [],
        'created_at' => Date::now()->subDays(2),
    ]);

    return [$visitor, $event];
}

it('keeps only what totals need of a person without consent for statistics', function (?bool $statistics): void {
    [$visitor, $event] = visitorFromAnAd();

    if ($statistics !== null) {
        recordCookieConsent($visitor, Date::now()->subDays(2), statistics: $statistics, marketing: true);
    }

    $this->artisan('visitor-tracking:minimize')->assertSuccessful();

    expect($visitor->fresh())
        ->ip_address->toBeNull()
        ->user_agent->toBeNull()
        ->device->toBe('smartphone')
        ->geo_country->toBe('NL')
        ->and($event->fresh()->url)->toBe('https://example.com/product/dress?utm_source=facebook&fbclid=-&size=110#reviews');
})->with([
    'no choice yet' => [null],
    'statistics refused' => [false],
]);

it('leaves the data of a visitor with consent for statistics whole', function (): void {
    [$visitor, $event] = visitorFromAnAd();
    recordCookieConsent($visitor, Date::now()->subDays(2));

    $this->artisan('visitor-tracking:minimize')->assertSuccessful();

    expect($visitor->fresh()->ip_address)->toBe('192.168.1.0')
        ->and($event->fresh()->url)->toContain('fbclid=IwAR123abc');
});

it('minimizes a visitor who withdrew their consent', function (): void {
    [$visitor, $event] = visitorFromAnAd();
    recordCookieConsent($visitor, Date::now()->subDays(2));
    recordCookieConsent($visitor, Date::now()->subDay()->subHour(), statistics: false);

    $this->artisan('visitor-tracking:minimize')->assertSuccessful();

    expect($visitor->fresh()->user_agent)->toBeNull()
        ->and($event->fresh()->url)->toContain('fbclid=-');
});

it('waits the configured hours, so the visit and its totals are counted first', function (): void {
    config(['visitor-tracking.analytics.minimize_after_hours' => 48]);
    [$visitor, $event] = visitorFromAnAd(['created_at' => Date::now()->subHours(30)]);
    $event->update(['created_at' => Date::now()->subHours(30)]);

    $this->artisan('visitor-tracking:minimize')->assertSuccessful();

    expect($visitor->fresh()->user_agent)->not->toBeNull()
        ->and($event->fresh()->url)->toContain('fbclid=IwAR123abc');
});

it('keeps the user agent of a bot', function (): void {
    [$bot] = visitorFromAnAd(['is_bot' => true, 'user_agent' => 'Googlebot/2.1']);

    $this->artisan('visitor-tracking:minimize')->assertSuccessful();

    expect($bot->fresh()->user_agent)->toBe('Googlebot/2.1');
});

it('still tells the channel of a masked click id', function (): void {
    $url = Minimization::minimizeUrl('https://example.com/?gclid=Cj0KCQ&email=someone%40example.com&utm_campaign=winter');

    expect($url)->toBe('https://example.com/?gclid=-&utm_campaign=winter')
        ->and(TrafficSource::fromUrl($url)['platform'])->toBe('google');
});
