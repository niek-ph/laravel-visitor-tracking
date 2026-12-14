<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

uses(RefreshDatabase::class);

beforeEach(function () {
    useConsentServices();
    Config::set('app.name', 'Testwinkel');
    app()->setLocale('nl');
});

function statementCategory(string $key): array
{
    return collect(resolve(CookieStatement::class)->categories())->firstWhere('key', $key);
}

it('lists the categories with the site and the services that are on', function () {
    expect(array_column(resolve(CookieStatement::class)->categories(), 'key'))->toBe(['necessary', 'analytics', 'statistics', 'marketing'])
        ->and(array_column(statementCategory('necessary')['parties'], 'key'))->toBe(['own', 'webwinkelkeur'])
        ->and(array_column(statementCategory('statistics')['parties'], 'key'))->toBe(['own', 'clarity'])
        ->and(array_column(statementCategory('marketing')['parties'], 'key'))->toBe(['meta', 'tiktok'])
        ->and(statementCategory('necessary')['parties'][0]['name'])->toBe('Testwinkel');

    TrackingScriptSetting::query()->create(['script' => 'tiktok', 'enabled' => false]);

    expect(array_column(statementCategory('marketing')['parties'], 'key'))->toBe(['meta']);
});

it('lists the own necessary cookies of the site', function () {
    CookieStatement::necessary(fn () => [
        StoredItem::cookie('cart', 'Onthoudt je winkeltas.', Duration::days(30)),
        StoredItem::localStorage('popup_*', 'Onthoudt welke pop-up je wegklikte.'),
    ]);

    $items = collect(statementCategory('necessary')['parties'][0]['items'])->keyBy('name');

    expect($items->keys()->all())->toContain('consent', 'XSRF-TOKEN', 'cart', 'popup_…')
        ->and($items['cart']['duration'])->toBe('30 dagen')
        ->and($items['popup_…'])->toMatchArray(['kind' => 'local_storage', 'kind_label' => 'lokale opslag', 'duration' => 'Tot je het wist']);
});

it('moves the visitor cookie to statistics when the site only tracks with consent', function () {
    Config::set('visitor-tracking.consent.analytics_without_consent', false);

    expect(array_column(resolve(CookieStatement::class)->categories(), 'key'))->not->toContain('analytics')
        ->and(array_column(statementCategory('statistics')['parties'][0]['items'], 'name'))->toBe(['visitor_tag']);
});

it('clears the storage of every service of a category, also one that is off', function () {
    TrackingScriptSetting::query()->create(['script' => 'tiktok', 'enabled' => false]);

    $storage = resolve(CookieStatement::class)->storagePerCategory();

    expect($storage['marketing'])->toContain('_fbp', 'lastExternalReferrer', '_ttp', 'ttcsid_*', 'tt_*')
        ->and($storage['statistics'])->toBe(['_clck', '_clsk', 'CLID', 'MUID']);
});

it('fills the services of a category into a text, and drops a line without any', function () {
    TrackingScriptSetting::query()->create(['script' => 'clarity', 'enabled' => false]);

    $text = "Marketing: %%services:marketing%%.\nStatistieken: %%diensten:statistics%%.\nEinde.";

    expect(resolve(CookieStatement::class)->fillServices($text))
        ->toBe("Marketing: Meta (Facebook en Instagram) en TikTok.\nEinde.");
});

it('speaks the language of the request', function () {
    app()->setLocale('en');

    expect(statementCategory('marketing')['parties'][0]['name'])->toBe('Meta (Facebook and Instagram)')
        ->and(collect(statementCategory('marketing')['parties'][0]['items'])->firstWhere('name', '_fbp')['duration'])->toBe('3 months')
        ->and(resolve(CookieStatement::class)->fillServices('%%services:marketing%%'))->toBe('Meta (Facebook and Instagram) and TikTok');
});

it('tells the notice per category whom the consent is for', function () {
    expect(resolve(CookieStatement::class)->partiesPerCategory())->toBe([
        'functional' => [],
        'statistics' => [['key' => 'own', 'name' => 'Testwinkel'], ['key' => 'clarity', 'name' => 'Microsoft Clarity']],
        'marketing' => [['key' => 'meta', 'name' => 'Meta (Facebook en Instagram)'], ['key' => 'tiktok', 'name' => 'TikTok']],
    ]);
});
