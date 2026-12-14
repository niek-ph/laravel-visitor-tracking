<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    app()->setLocale('nl');
    $this->user = User::query()->create(['name' => 'Ada', 'password' => 'geheim-wachtwoord']);
});

function allowChangingIdentifiers(bool $allowed = true): void
{
    Gate::define('change-tracking-script-ids', fn () => $allowed);
}

function scriptToggles(array $overrides = []): array
{
    $toggles = [];

    foreach (['webwinkelkeur', 'meta', 'tiktok', 'clarity'] as $key) {
        $toggles[$key] = ['enabled' => true, 'tracks_events' => true, 'links_visitors' => true, ...($overrides[$key] ?? [])];
    }

    return ['scripts' => $toggles];
}

it('shows the services of the site with the urls under its own route names', function () {
    allowChangingIdentifiers(false);

    $this->actingAs($this->user)
        ->get('/settings/scripts')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/scripts')
            ->where('canChangeIdentifiers', false)
            ->where('updateUrl', route('settings.scripts.update'))
            ->has('scripts', 4)
            ->where('scripts.1.key', 'meta')
            ->where('scripts.1.identifier', '123456789012345')
            ->where('scripts.1.identifier_url', route('settings.scripts.identifier.update', 'meta'))
            ->where('scripts.1.consent_category', 'marketing')
            ->where('scripts.0.supports_events', false));
});

it('saves which services are on, leaving off what a service does not support', function () {
    $this->actingAs($this->user)
        ->put('/settings/scripts', scriptToggles(['tiktok' => ['enabled' => false]]))
        ->assertRedirect(route('settings.scripts.edit'));

    expect(TrackingScriptSetting::query()->where('script', 'tiktok')->value('enabled'))->toBeFalse()
        ->and(TrackingScriptSetting::query()->where('script', 'webwinkelkeur')->value('tracks_events'))->toBeFalse()
        ->and(resolve(TrackingScripts::class)->shouldLoad('tiktok'))->toBeFalse();
});

it('changes an id only with the gate, the id typed twice and the password', function () {
    $request = ['identifier' => '987654321098765', 'identifier_confirmation' => '987654321098765', 'password' => 'geheim-wachtwoord'];

    allowChangingIdentifiers(false);

    $this->actingAs($this->user)->put('/settings/scripts/meta/identifier', $request)->assertForbidden();

    allowChangingIdentifiers();

    $this->actingAs($this->user)
        ->put('/settings/scripts/meta/identifier', [...$request, 'password' => 'fout'])
        ->assertSessionHasErrors(['password' => 'Dit wachtwoord klopt niet.']);

    $this->actingAs($this->user)
        ->put('/settings/scripts/meta/identifier', $request)
        ->assertRedirect(route('settings.scripts.edit'));

    $setting = TrackingScriptSetting::query()->where('script', 'meta')->sole();

    expect($setting->identifier)->toBe('987654321098765')
        ->and($setting->previous_identifier)->toBe('123456789012345')
        ->and((string) $setting->identifier_changed_by)->toBe((string) $this->user->id)
        ->and(resolve(TrackingScripts::class)->identifier('meta'))->toBe('987654321098765');

    $this->actingAs($this->user)
        ->get('/settings/scripts')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('scripts.1.identifier_changed.by', 'Ada')
            ->where('scripts.1.identifier_changed.previous', '123456789012345'));
});

it('refuses an id in another form than the tool uses', function () {
    allowChangingIdentifiers();

    $this->actingAs($this->user)
        ->put('/settings/scripts/meta/identifier', ['identifier' => 'abc', 'identifier_confirmation' => 'abc', 'password' => 'geheim-wachtwoord'])
        ->assertSessionHasErrors(['identifier' => 'Dit is geen geldige Pixel-ID. Zo ziet die eruit: 123456789012345.']);
});

it('knows no service the site does not have', function () {
    allowChangingIdentifiers();

    $this->actingAs($this->user)
        ->put('/settings/scripts/klaviyo/identifier', ['identifier' => 'AbC123', 'identifier_confirmation' => 'AbC123', 'password' => 'geheim-wachtwoord'])
        ->assertNotFound();
});
