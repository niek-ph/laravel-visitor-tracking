<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;
use NiekPH\LaravelVisitorTracking\Consent\Events\ConsentGiven;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    Queue::fake();
});

it('keeps the choice as proof and in the cookie', function () {
    app()->setLocale('en');

    $response = $this->postJson('/cookie-consent', ['statistics' => true, 'marketing' => false, 'method' => 'custom'], [
        'User-Agent' => chromeUserAgent(),
        'REMOTE_ADDR' => '203.0.113.77',
    ]);

    $record = ConsentRecord::query()->sole();

    expect($record->statistics)->toBeTrue()
        ->and($record->marketing)->toBeFalse()
        ->and($record->method)->toBe('custom')
        ->and($record->version)->toBe(CookieConsent::currentVersion())
        ->and($record->parties)->toEqual(['functional' => [], 'statistics' => ['clarity'], 'marketing' => ['meta', 'tiktok']])
        ->and($record->locale)->toBe('en')
        ->and($record->ip_address)->toBe('203.0.113.0');

    $response->assertOk()
        ->assertJsonPath('consent.choice.id', $record->id)
        ->assertJsonPath('consent.choice.categories', ['functional' => false, 'statistics' => true, 'marketing' => false]);

    $cookie = json_decode($response->getCookie('consent')->getValue(), true);

    expect($cookie)->toMatchArray(['id' => $record->id, 'c' => ['functional' => false, 'statistics' => true, 'marketing' => false]]);
});

it('takes the choice per category, also as fields of their own from an older frontend', function (array $choice) {
    $this->postJson('/cookie-consent', [...$choice, 'method' => 'custom'])->assertOk();

    expect(ConsentRecord::query()->sole())
        ->functional->toBeTrue()
        ->statistics->toBeFalse()
        ->marketing->toBeTrue();
})->with([
    'per category' => [['categories' => ['functional' => true, 'statistics' => false, 'marketing' => true]]],
    'fields of their own' => [['functional' => true, 'statistics' => false, 'marketing' => true]],
]);

it('accepts or rejects everything for those methods, whatever else is sent', function (string $method, bool $expected) {
    $this->postJson('/cookie-consent', ['statistics' => ! $expected, 'marketing' => ! $expected, 'method' => $method])->assertOk();

    expect(ConsentRecord::query()->sole())
        ->statistics->toBe($expected)
        ->marketing->toBe($expected);
})->with([
    'accept all' => ['accept_all', true],
    'reject all' => ['reject_all', false],
]);

it('only takes the methods of the notice and those of the site', function () {
    $this->postJson('/cookie-consent', ['statistics' => true, 'marketing' => true, 'method' => 'newsletter'])
        ->assertUnprocessable();

    Config::set('visitor-tracking.consent.methods', ['newsletter']);

    $this->postJson('/cookie-consent', ['statistics' => true, 'marketing' => true, 'method' => 'newsletter'])
        ->assertOk();
});

it('records the choice with the visitor', function () {
    $this->postJson('/cookie-consent', ['statistics' => true, 'marketing' => true, 'method' => 'accept_all'], [
        'User-Agent' => chromeUserAgent(),
    ])->assertOk();

    $event = queuedTrackingEvents()->first(fn ($event) => $event instanceof CookieConsentEvent);

    expect($event->getData())->toMatchArray([
        'statistics' => true,
        'marketing' => true,
        'consent_id' => ConsentRecord::query()->sole()->id,
        'method' => 'accept_all',
        'remembered' => false,
    ]);
});

it('tells the site, with the choice the request came with', function () {
    Event::fake([ConsentGiven::class]);

    $this->withCredentials()
        ->withCookie('consent', consentCookieValue(true, true))
        ->postJson('/cookie-consent', ['statistics' => false, 'marketing' => false, 'method' => 'reject_all'])
        ->assertOk();

    Event::assertDispatched(ConsentGiven::class, fn (ConsentGiven $event) => $event->previous?->allows(ConsentCategory::STATISTICS) === true
        && $event->consent->allows(ConsentCategory::STATISTICS) === false
        && $event->record->is(ConsentRecord::query()->sole()));
});

it('stores the address from the proxy header, shortened, and the language of the page', function () {
    Config::set('visitor-tracking.ip_address_header', 'CF-Connecting-IP');

    $this->postJson('/cookie-consent', ['method' => 'accept_all', 'locale' => 'de'], [
        'CF-Connecting-IP' => '198.51.100.23',
        'REMOTE_ADDR' => '10.0.0.1',
    ])->assertOk()->assertJsonPath('consent.parties.marketing.0.name', 'Meta (Facebook und Instagram)');

    expect(ConsentRecord::query()->sole())
        ->ip_address->toBe('198.51.100.0')
        ->locale->toBe('de');
});

it('refuses a language that is not a locale', function () {
    $this->postJson('/cookie-consent', ['method' => 'accept_all', 'locale' => '../secrets'])->assertUnprocessable();
});

it('limits choices per IPv6 network, not per address', function () {
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $this->postJson('/cookie-consent', ['method' => 'reject_all'], ['REMOTE_ADDR' => "2001:db8:1:2::{$attempt}"])->assertOk();
    }

    $this->postJson('/cookie-consent', ['method' => 'reject_all'], ['REMOTE_ADDR' => '2001:db8:1:2::ff'])->assertTooManyRequests();
    $this->postJson('/cookie-consent', ['method' => 'reject_all'], ['REMOTE_ADDR' => '2001:db8:1:3::1'])->assertOk();
});
