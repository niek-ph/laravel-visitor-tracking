<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;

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

it('prunes old proof of consent every day', function () {
    $commands = collect(resolve(Schedule::class)->events())->map->command->filter(fn (?string $command) => str_contains((string) $command, 'model:prune'));

    expect($commands->sole())->toContain('ConsentRecord');
});
