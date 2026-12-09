<?php

use Illuminate\Support\Arr;
use NiekPH\LaravelVisitorTracking\Consent\Duration;

/**
 * Every language has every line, so a site in any of them shows no keys.
 */
it('has every line in every language', function (string $file) {
    $lines = fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../../resources/lang/{$locale}/{$file}.php"));
    $dutch = $lines('nl');

    foreach (['en', 'de', 'es'] as $locale) {
        expect($lines($locale))->toEqualCanonicalizing($dutch);
    }
})->with(['consent', 'services', 'script_settings']);

it('says how long a cookie lasts in the language of the request', function (string $locale, string $expected) {
    app()->setLocale($locale);

    expect(Duration::months(13))->toBe($expected);
})->with([
    ['nl', '13 maanden'],
    ['en', '13 months'],
    ['de', '13 Monate'],
    ['es', '13 meses'],
]);
