<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
});

function requestWithConsent(bool $statistics, bool $marketing): Request
{
    $request = Request::create('/');
    CookieConsent::fromValue(consentCookieValue($statistics, $marketing), [])?->remember($request);

    return $request;
}

it('sends events from the server only after consent for the category of the service', function () {
    expect(Consent::sendsEvents('meta', Request::create('/')))->toBeFalse()
        ->and(Consent::sendsEvents('meta', requestWithConsent(true, false)))->toBeFalse()
        ->and(Consent::sendsEvents('meta', requestWithConsent(false, true)))->toBeTrue();
});

it('sends no events when the script settings turned them off, or the site does not have the service', function () {
    TrackingScriptSetting::query()->create(['script' => 'meta', 'tracks_events' => false]);

    expect(Consent::sendsEvents('meta', requestWithConsent(true, true)))->toBeFalse()
        ->and(Consent::sendsEvents('klaviyo', requestWithConsent(true, true)))->toBeFalse();
});
