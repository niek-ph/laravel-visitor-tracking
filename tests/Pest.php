<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Services\Clarity;
use NiekPH\LaravelVisitorTracking\Consent\Services\Meta;
use NiekPH\LaravelVisitorTracking\Consent\Services\TikTok;
use NiekPH\LaravelVisitorTracking\Consent\Services\WebwinkelKeur;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;
use NiekPH\LaravelVisitorTracking\Tests\TestCase;
use NiekPH\LaravelVisitorTracking\TrackingEvents\TrackingEvent;

uses(TestCase::class)->in(__DIR__);

function chromeUserAgent(): string
{
    return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
}

/**
 * Handle the tracking jobs pushed so far, in order, and start a fresh fake queue for the next ones.
 */
function handleQueuedTrackingJobs(): void
{
    $jobs = Queue::pushed(InsertEventsJob::class);

    Queue::fake();

    $jobs->each->handle();
}

/**
 * The key type the suite runs with: bigInteger, or uuid or ulid through TEST_ID_TYPE.
 */
function testIdType(): string
{
    return (string) (getenv('TEST_ID_TYPE') ?: 'bigInteger');
}

/**
 * A fixed id of the test key type: 7, or a uuid or ulid made from 7.
 */
function testUserId(int $number): int|string
{
    return match (testIdType()) {
        'uuid' => sprintf('00000000-0000-7000-8000-%012d', $number),
        'ulid' => sprintf('%026d', $number),
        default => $number,
    };
}

function visitorTrackingMigration(): object
{
    return include __DIR__.'/../database/migrations/create_visitor_tracking_tables.php.stub';
}

function analyticsMigration(): object
{
    return include __DIR__.'/../database/migrations/create_visitor_tracking_analytics_tables.php.stub';
}

function consentMigration(): object
{
    return include __DIR__.'/../database/migrations/create_visitor_tracking_consent_tables.php.stub';
}

function createAccountsTable(string $table, string $idType): void
{
    Schema::dropIfExists($table);
    Schema::create($table, fn (Blueprint $table) => match ($idType) {
        'uuid' => $table->uuid('id')->primary(),
        'ulid' => $table->ulid('id')->primary(),
        default => $table->id(),
    });
}

/**
 * For tests that run the migration themselves: no visitor tables yet, and the users table for the
 * foreign key. On a database that was never migrated, it migrates first: migrate:fresh only wipes a
 * database with a migrations table, so tables made here without one would break the next
 * RefreshDatabase test on Postgres and MySQL.
 */
function startWithoutVisitorTrackingTables(): void
{
    if (! Schema::hasTable('migrations')) {
        Artisan::call('migrate');
    }

    consentMigration()->down();
    visitorTrackingMigration()->down();
}

/**
 * Leave the default schema behind, for the other tests on Postgres and MySQL.
 */
function restoreDefaultVisitorTrackingSchema(): void
{
    Schema::dropIfExists('tracked_visitor_events');
    Schema::dropIfExists('tracked_visitors');

    Config::set('visitor-tracking.database.id_type', testIdType());
    Config::set('visitor-tracking.database.tables', ['visitors' => 'visitors', 'visitor_events' => 'visitor_events']);
    Config::set('visitor-tracking.users', ['id_type' => testIdType(), 'table' => 'users', 'column' => 'id']);

    Config::set('visitor-tracking.consent.tables', ['consent_records' => 'consent_records', 'tracking_script_settings' => 'tracking_script_settings']);

    $migration = visitorTrackingMigration();
    consentMigration()->down();
    $migration->down();
    Schema::dropIfExists('tracked_accounts');
    $migration->up();
    consentMigration()->up();
}

/**
 * The services of the site, each with its id from the config.
 *
 * @param  array<class-string, string|null>  $services
 */
function useConsentServices(array $services = [
    WebwinkelKeur::class => '1234567',
    Meta::class => '123456789012345',
    TikTok::class => 'C1A2B3C4D5E6F7G8H9I0',
    Clarity::class => 'ab12cd34ef',
]): void
{
    Config::set('visitor-tracking.consent.services', $services);
    app()->forgetScopedInstances();
}

/**
 * The value of the consent cookie, for a choice given now for the services that are on.
 *
 * @param  array<string, list<string>>|null  $parties
 */
function consentCookieValue(bool $statistics, bool $marketing, ?array $parties = null, ?string $version = null, bool $functional = false): string
{
    return new CookieConsent(
        ['functional' => $functional, 'statistics' => $statistics, 'marketing' => $marketing],
        id: (string) Str::uuid(),
        givenAt: CarbonImmutable::now(),
        version: $version ?? CookieConsent::currentVersion(),
        parties: $parties ?? resolve(TrackingScripts::class)->consentParties(),
    )->toCookieValue();
}

/**
 * The tracking events queued so far, in order.
 *
 * @return Collection<int, TrackingEvent>
 */
function queuedTrackingEvents(): Collection
{
    return Queue::pushed(InsertEventsJob::class)->flatMap(fn (InsertEventsJob $job) => $job->events)->values();
}

/**
 * A choice in the cookie notice as TrackCookieConsent records it.
 */
function recordCookieConsent(Visitor $visitor, DateTimeInterface $at, bool $statistics = true, bool $marketing = false): VisitorEvent
{
    return VisitorEvent::factory()->create([
        'visitor_id' => $visitor->id,
        'name' => 'cookie_consent',
        'url' => 'https://example.com/',
        'data' => ['functional' => false, 'statistics' => $statistics, 'marketing' => $marketing, 'required_in_region' => true],
        'created_at' => $at,
    ]);
}
