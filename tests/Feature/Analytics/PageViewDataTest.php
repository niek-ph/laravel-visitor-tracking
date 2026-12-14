<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\Services\Clarity;
use NiekPH\LaravelVisitorTracking\Consent\Services\TikTok;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Queue::fake();
    Config::set('visitor-tracking.require_returning_visitor', false);
    Config::set('visitor-tracking.consent.services', []);
});

function trackedPageViewData(array $headers = []): array
{
    test()->get('/', $headers)->assertOk();

    return queuedTrackingEvents()->sole()->getData();
}

it('keeps no referrer unless the site turns it on', function (): void {
    expect(trackedPageViewData(['Referer' => 'https://www.google.com/search?q=red']))->toBe([]);
});

it('keeps the host of the site a page view came from, and nothing of the site itself', function (): void {
    Config::set('visitor-tracking.analytics.record_referrer', true);

    expect(trackedPageViewData(['Referer' => 'https://www.google.com/search?q=red']))->toBe(['referrer' => 'www.google.com']);

    Queue::fake();

    expect(trackedPageViewData(['Referer' => 'http://localhost/other-page']))->toBe([]);
});

it('keeps which scripts a full page load has with the cookie notice, and not on an Inertia visit', function (): void {
    useConsentServices([Clarity::class => 'ab12cd34ef', TikTok::class => null]);

    expect(trackedPageViewData()['scripts'])->toBe(['clarity']);

    Queue::fake();

    expect(trackedPageViewData(['X-Inertia' => 'true']))->not->toHaveKey('scripts');
});
