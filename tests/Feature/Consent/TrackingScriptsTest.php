<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\Services\Clarity;
use NiekPH\LaravelVisitorTracking\Consent\Services\Klaviyo;
use NiekPH\LaravelVisitorTracking\Consent\Services\Meta;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Consent\TrackingVisitorId;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices([
        Meta::class => '123456789012345',
        Klaviyo::class => null,
        Clarity::class => 'ab12cd34ef',
    ]);
});

afterEach(function () {
    VisitorTracking::trackWhen(null);
});

it('loads a service of the site with an id until it is turned off in the script settings', function () {
    $scripts = resolve(TrackingScripts::class);

    expect($scripts->shouldLoad('meta'))->toBeTrue()
        ->and($scripts->shouldLoad('klaviyo'))->toBeFalse()
        ->and($scripts->shouldLoad('tiktok'))->toBeFalse();

    TrackingScriptSetting::query()->create(['script' => 'meta', 'enabled' => false]);

    expect(resolve(TrackingScripts::class)->shouldLoad('meta'))->toBeFalse();
});

it('uses the id set in the script settings instead of the one from the config', function () {
    $setting = TrackingScriptSetting::query()->firstOrNew(['script' => 'klaviyo']);
    $setting->forceFill(['identifier' => 'AbC123'])->save();

    $scripts = resolve(TrackingScripts::class);

    expect($scripts->identifier('klaviyo'))->toBe('AbC123')
        ->and($scripts->identifierIsChanged('klaviyo'))->toBeTrue()
        ->and($scripts->identifierIsChanged('meta'))->toBeFalse()
        ->and($scripts->shouldLoad('klaviyo'))->toBeTrue();
});

it('names per category the services in the head that need consent', function () {
    expect(resolve(TrackingScripts::class)->consentParties())->toBe([
        'functional' => [],
        'statistics' => ['clarity'],
        'marketing' => ['meta'],
    ]);
});

it('sends events and the visitor id only as the script settings say', function () {
    TrackingScriptSetting::query()->create(['script' => 'meta', 'tracks_events' => false]);
    TrackingScriptSetting::query()->create(['script' => 'clarity', 'links_visitors' => false]);

    $scripts = resolve(TrackingScripts::class);

    expect($scripts->tracksEvents('meta'))->toBeFalse()
        ->and($scripts->tracksEvents('clarity'))->toBeTrue()
        ->and($scripts->linksVisitors('clarity'))->toBeFalse()
        ->and($scripts->linksVisitors('meta'))->toBeTrue();
});

it('gives the frontend the visitor id for Clarity, not for a request that is not tracked', function () {
    $request = Request::create('/');
    $frontend = resolve(TrackingScripts::class)->forFrontend($request);

    expect($frontend['events'])->toBe(['meta' => true, 'klaviyo' => false, 'clarity' => true])
        ->and($frontend['visitor_ids']['clarity'])->toBe(TrackingVisitorId::fromRequest($request));

    VisitorTracking::trackWhen(fn () => false);

    expect(resolve(TrackingScripts::class)->forFrontend(Request::create('/'))['visitor_ids'])->toBe(['clarity' => null]);
});

it('refuses a class that is not a service', function () {
    useConsentServices([stdClass::class => 'x']);

    resolve(TrackingScripts::class)->services();
})->throws(InvalidArgumentException::class);
