<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;
use NiekPH\LaravelVisitorTracking\VisitorTag;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    Queue::fake();
    Config::set('visitor-tracking.consent.analytics_without_consent', false);
});

it('sets no visitor cookie and tracks nothing before consent for statistics', function () {
    $this->get('/')->assertOk()->assertCookieMissing('visitor_tag');

    Queue::assertNothingPushed();
});

it('tracks once the visitor allowed statistics', function () {
    // The page route has no cookie encryption.
    $this->withUnencryptedCookie('consent', consentCookieValue(true, false))
        ->get('/')
        ->assertOk()
        ->assertCookie('visitor_tag');

    Queue::assertPushed(InsertEventsJob::class);
});

it('stores a refusal as proof without a visitor, and removes the visitor cookie', function () {
    $response = $this->postJson('/cookie-consent', ['method' => 'reject_all'])->assertOk();

    expect(ConsentRecord::query()->sole()->visitor_id)->toBeNull()
        ->and($response->getCookie('visitor_tag', false)?->isCleared())->toBeTrue();

    Queue::assertNothingPushed();
});

it('prunes old proof of consent every day, on one server', function () {
    $events = collect(resolve(Schedule::class)->events())->filter(fn (Event $event) => str_contains((string) $event->command, 'model:prune'));

    expect($events->sole()->command)->toContain('ConsentRecord')
        ->and($events->sole()->onOneServer)->toBeTrue();
});

it('leaves pruning the proof of consent to the site when it turns that off', function () {
    config(['visitor-tracking.consent.schedule_pruning' => false]);
    app()->forgetInstance(Schedule::class);

    $commands = collect(resolve(Schedule::class)->events())->map->command->filter(fn (?string $command) => str_contains((string) $command, 'model:prune'));

    expect($commands)->toBeEmpty();
});

it('removes the visitor cookie when the notice asks again', function () {
    $this->withCookie('visitor_tag', 'anon_returning:'.time())
        ->get('/page')
        ->assertOk()
        ->assertCookieExpired('visitor_tag');
});

it('keeps the visitor cookie of a visitor who allows statistics', function () {
    $this->withCookie('visitor_tag', 'anon_returning:'.time())
        ->withCookie('consent', consentCookieValue(true, false))
        ->get('/page')
        ->assertOk()
        ->assertCookieMissing('visitor_tag');
});

it('sets the visitor cookie once consent comes later in the same request', function () {
    $request = Request::create('/');

    new VisitorTag($request);
    expect(Cookie::getQueuedCookies())->toBe([]);

    CookieConsent::fromValue(consentCookieValue(true, false), [])->remember($request);
    new VisitorTag($request);

    expect(collect(Cookie::getQueuedCookies())->map->getName()->all())->toContain('visitor_tag');
});
