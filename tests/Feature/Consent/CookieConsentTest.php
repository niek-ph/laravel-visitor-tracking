<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
});

it('reads a choice from the value of the cookie', function () {
    $consent = CookieConsent::fromValue(consentCookieValue(true, false), resolve(TrackingScripts::class)->consentParties());

    expect($consent)->toBeInstanceOf(CookieConsent::class)
        ->and($consent->allows(ConsentCategory::STATISTICS))->toBeTrue()
        ->and($consent->allows(ConsentCategory::MARKETING))->toBeFalse();
});

it('asks again for another version of the cookie statement', function () {
    $value = consentCookieValue(true, true);
    Config::set('visitor-tracking.consent.version', '2');

    expect(CookieConsent::fromValue($value, resolve(TrackingScripts::class)->consentParties()))->toBeNull();
});

it('asks again once the choice is older than the configured days', function () {
    $value = consentCookieValue(true, true);

    $this->travel(366)->days();

    expect(CookieConsent::fromValue($value, resolve(TrackingScripts::class)->consentParties()))->toBeNull();
});

it('asks again for a new service in an allowed category, but not in a refused one', function () {
    $named = ['statistics' => ['clarity'], 'marketing' => ['meta']];
    $now = ['statistics' => ['clarity'], 'marketing' => ['meta', 'tiktok']];

    expect(CookieConsent::fromValue(consentCookieValue(true, true, $named), $now))->toBeNull()
        ->and(CookieConsent::fromValue(consentCookieValue(true, false, $named), $now))->toBeInstanceOf(CookieConsent::class);
});

it('ignores a value that is not a choice', function (string $value) {
    expect(CookieConsent::fromValue($value, []))->toBeNull();
})->with([
    'not json' => 'yes',
    'missing categories' => '{"id":"a","v":"1","at":1}',
]);

it('reads a choice from a cookie written before there were more than two categories', function () {
    $value = json_encode(['id' => 'a', 'v' => CookieConsent::currentVersion(), 's' => true, 'm' => false, 'p' => resolve(TrackingScripts::class)->consentParties(), 'at' => now()->getTimestamp()]);

    $consent = CookieConsent::fromValue($value, resolve(TrackingScripts::class)->consentParties());

    expect($consent?->categories)->toBe(['functional' => false, 'statistics' => true, 'marketing' => false]);
});

it('asks again for a category that had no services when the visitor chose', function () {
    $named = ['functional' => [], 'statistics' => ['clarity'], 'marketing' => ['meta']];

    expect(CookieConsent::fromValue(consentCookieValue(true, true, $named), [...$named, 'functional' => ['youtube']]))->toBeNull()
        ->and(CookieConsent::fromValue(consentCookieValue(true, true, $named), $named))->toBeInstanceOf(CookieConsent::class);
});
