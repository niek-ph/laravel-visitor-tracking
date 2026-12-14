<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Consent\Services\Klaviyo;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\CustomTrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
});

it('publishes the consent migration after the base migration, which it refers to', function () {
    $base = basename(array_values(ServiceProvider::pathsToPublish(null, 'visitor-tracking-migrations'))[0]);
    $consent = basename(array_values(ServiceProvider::pathsToPublish(null, 'visitor-tracking-consent-migrations'))[0]);

    expect(strcmp($base, $consent))->toBeLessThan(0);
});

it('stores the user of users.guard with the proof, as the user_id columns refer to them', function () {
    Config::set('auth.guards.customers', ['driver' => 'session', 'provider' => 'users']);
    Config::set('visitor-tracking.users.guard', 'customers');
    $customer = User::query()->create(['name' => 'Bo']);
    $staff = User::query()->create(['name' => 'Cas']);

    $this->actingAs($customer, 'customers')->postJson('/cookie-consent', ['method' => 'accept_all'])->assertOk();

    expect(ConsentRecord::query()->sole()->user_id)->toEqual($customer->id);

    ConsentRecord::query()->delete();
    auth()->guard('customers')->logout();

    $this->actingAs($staff, 'web')->postJson('/cookie-consent', ['method' => 'accept_all'])->assertOk();

    expect(ConsentRecord::query()->sole()->user_id)->toBeNull();
});

it('keeps the recorded choice under the configured session key', function () {
    Config::set('visitor-tracking.consent.session_key', 'cookie_consent');

    $this->withCookie('consent', consentCookieValue(true, false))
        ->get('/page')
        ->assertSessionHas('cookie_consent', fn (array $recorded) => $recorded['statistics'] === true);
});

it('limits changing an id with the configured rate limiter', function () {
    Config::set('visitor-tracking.consent.script_settings.throttle', 'admin-password');

    Route::prefix('other')->name('other.')->group(fn () => Consent::scriptSettingsRoutes());
    Route::getRoutes()->refreshNameLookups();

    expect(Route::getRoutes()->getByName('other.scripts.identifier.update')->middleware())->toContain('throttle:admin-password');
});

it('uses the model of the site for the settings of the services', function () {
    Config::set('visitor-tracking.consent.models.tracking_script_setting', CustomTrackingScriptSetting::class);
    CustomTrackingScriptSetting::$saved = 0;

    $this->actingAs(User::query()->create(['name' => 'Ada']))
        ->put('/settings/scripts', ['scripts' => collect(['webwinkelkeur', 'meta', 'tiktok', 'clarity'])
            ->mapWithKeys(fn (string $key) => [$key => ['enabled' => true, 'tracks_events' => true, 'links_visitors' => true]])
            ->all()])
        ->assertRedirect();

    expect(CustomTrackingScriptSetting::$saved)->toBe(4);
});

it('lets only the gate open the script settings when the site sets one', function () {
    Config::set('visitor-tracking.consent.script_settings.gate', 'manage-scripts');
    Gate::define('manage-scripts', fn (User $user) => $user->name === 'Ada');

    $this->actingAs(User::query()->create(['name' => 'Bo']))->get('/settings/scripts')->assertForbidden();
    $this->actingAs(User::query()->create(['name' => 'Bo']))->put('/settings/scripts', [])->assertForbidden();
    $this->actingAs(User::query()->create(['name' => 'Ada']))->get('/settings/scripts')->assertOk();
});

it('does not load a service whose id in the config has another form than the tool uses', function () {
    useConsentServices([Klaviyo::class => "AbC123'};alert(1);//"]);

    expect(resolve(TrackingScripts::class)->shouldLoad('klaviyo'))->toBeFalse();
});
