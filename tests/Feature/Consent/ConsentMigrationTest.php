<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

/**
 * Runs the published consent migration on the test connection, also on Postgres and MySQL
 * (DB_CONNECTION=pgsql or DB_CONNECTION=mysql).
 */
beforeEach(function () {
    startWithoutVisitorTrackingTables();
});

afterEach(function () {
    restoreDefaultVisitorTrackingSchema();
});

it('creates and drops the consent tables for every id type', function (string $idType) {
    Config::set('visitor-tracking.database.id_type', $idType);
    Config::set('visitor-tracking.users.id_type', $idType);
    Config::set('visitor-tracking.users.table', 'tracked_accounts');
    createAccountsTable('tracked_accounts', $idType);

    visitorTrackingMigration()->up();
    $migration = consentMigration();
    $migration->up();

    expect(collect(Schema::getForeignKeys('consent_records'))->pluck('foreign_table')->sort()->values()->all())->toBe(['tracked_accounts', 'visitors'])
        ->and(Schema::hasIndex('consent_records', ['visitor_id']))->toBeTrue()
        ->and(Schema::hasIndex('consent_records', ['created_at']))->toBeTrue()
        ->and(Schema::hasIndex('tracking_script_settings', ['script'], 'unique'))->toBeTrue()
        ->and(Schema::getForeignKeys('tracking_script_settings'))->toBe([])
        ->and(Schema::hasColumn('consent_records', 'locale'))->toBeTrue();

    $migration->down();

    expect(Schema::hasTable('consent_records'))->toBeFalse()
        ->and(Schema::hasTable('tracking_script_settings'))->toBeFalse();
})->with(['bigInteger', 'uuid', 'ulid']);
