<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    Queue::fake();
});

function consentEvents(): array
{
    return queuedTrackingEvents()
        ->filter(fn ($event) => $event instanceof CookieConsentEvent)
        ->map(fn (CookieConsentEvent $event) => $event->getData())
        ->values()
        ->all();
}

it('records a choice from an earlier visit once, as remembered', function () {
    $this->withCookie('consent', consentCookieValue(true, false));

    $this->get('/page')->assertOk();
    $this->get('/page')->assertOk();

    expect(consentEvents())->toHaveCount(1)
        ->and(consentEvents()[0])->toMatchArray(['statistics' => true, 'marketing' => false, 'remembered' => true]);
});

it('records a choice that shows up later in the visit as made in it', function () {
    $this->get('/page')->assertOk();

    $this->withCookie('consent', consentCookieValue(false, true))->get('/page')->assertOk();

    expect(consentEvents())->toHaveCount(1)
        ->and(consentEvents()[0])->toMatchArray(['statistics' => false, 'marketing' => true, 'remembered' => false]);
});

it('records nothing without a choice', function () {
    $this->get('/page')->assertOk();

    expect(consentEvents())->toBe([]);
});

it('tells a remembered choice apart, also in events from before "remembered"', function (array $data, bool $remembered) {
    expect(CookieConsentEvent::isRemembered($data))->toBe($remembered);
})->with([
    'remembered' => [['remembered' => true], true],
    'made now' => [['remembered' => false, 'consent_id' => 'a'], false],
    'old, read from the cookie' => [['consent_id' => 'a'], true],
    'old, made in the notice' => [['consent_id' => 'a', 'method' => 'custom'], false],
]);
