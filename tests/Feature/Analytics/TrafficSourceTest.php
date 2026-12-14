<?php

use Illuminate\Support\Facades\Config;
use NiekPH\LaravelVisitorTracking\Analytics\TrafficSource;

it('reads an ad or a campaign link from the address first', function (): void {
    expect(TrafficSource::fromEvent('https://example.com/sale?fbclid=abc&utm_campaign=winter', ['referrer' => 'l.instagram.com']))
        ->toMatchArray(['channel' => 'Meta ad', 'kind' => 'ad', 'platform' => 'meta', 'campaign' => 'winter'])
        ->and(TrafficSource::fromEvent('https://example.com/?utm_source=newsletter&utm_medium=email', null))
        ->toMatchArray(['channel' => 'Campaign link', 'kind' => 'campaign', 'platform' => null, 'source' => 'newsletter']);
});

it('names the channels in the language of the request', function (): void {
    app()->setLocale('nl');

    expect(TrafficSource::fromUrl('https://example.com/?gclid=abc')['channel'])->toBe('Google-advertentie')
        ->and(TrafficSource::fromReferrer('mail.google.com')['channel'])->toBe('E-mail');
});

it('reads the kind of site a visitor came from', function (string $host, string $channel, string $kind): void {
    expect(TrafficSource::fromEvent('https://example.com/', ['referrer' => $host]))
        ->toMatchArray(['channel' => $channel, 'kind' => $kind]);
})->with([
    'Google' => ['www.google.com', 'Google', 'search'],
    'Google in another country' => ['www.google.de', 'Google', 'search'],
    'Gmail, not Google search' => ['mail.google.com', 'Email', 'email'],
    'Instagram' => ['l.instagram.com', 'Instagram', 'social'],
    'Facebook' => ['lm.facebook.com', 'Facebook', 'social'],
    'X' => ['t.co', 'X', 'social'],
    'a site that starts like t.co' => ['t.coolsite.example', 't.coolsite.example', 'referral'],
    'another site' => ['www.blog.example', 'blog.example', 'referral'],
]);

it('knows no source without an ad, a campaign link or another site', function (): void {
    expect(TrafficSource::fromEvent('https://example.com/sale', []))->toBeNull()
        ->and(TrafficSource::fromEvent('https://example.com/sale?size=104', null))->toBeNull();
});

it('keeps only the host of another site, not the site itself or its internal hosts', function (?string $referer, ?string $expected): void {
    Config::set('visitor-tracking.analytics.internal_hosts', ['*.checkout.example', 'pay.example']);

    expect(TrafficSource::referrerHost($referer, 'example.com'))->toBe($expected);
})->with([
    'a search engine, without its search' => ['https://www.google.com/search?q=red+dress', 'www.google.com'],
    'the site itself' => ['https://www.example.com/sale', null],
    'a subdomain of the site' => ['https://shop.example.com/', null],
    'an internal host by wildcard' => ['https://my-store.checkout.example/checkouts/1', null],
    'an internal host' => ['https://pay.example/done', null],
    'no referer' => [null, null],
]);

it('reads the campaign, ad set and ad of an ad link', function (): void {
    expect(TrafficSource::fromUrl('https://example.com/sale?fbclid=abc&utm_source=facebook&utm_campaign=Winter&utm_term=Parents%2025-45&utm_content=Video%20dress'))
        ->toMatchArray(['channel' => 'Meta ad', 'campaign' => 'Winter', 'term' => 'Parents 25-45', 'content' => 'Video dress']);
});

it('reads the id of a Meta ad and where it showed from the configured parameters', function (): void {
    Config::set('visitor-tracking.analytics.meta_ad_id_parameters', ['tw_adid', 'fbadid']);
    Config::set('visitor-tracking.analytics.meta_placement_parameters', ['tw_source']);

    expect(TrafficSource::fromUrl('https://example.com/sale?fbclid=abc&tw_source=ig&tw_adid=120210000000001'))
        ->toMatchArray(['channel' => 'Meta ad', 'ad_id' => '120210000000001', 'placement' => 'Instagram'])
        // Without the fbclid, as Safari can drop it: the ad id still tells a Meta ad.
        ->and(TrafficSource::fromUrl('https://example.com/?utm_source=fb&fbadid=987'))
        ->toMatchArray(['kind' => 'ad', 'platform' => 'meta', 'ad_id' => '987', 'placement' => 'Facebook'])
        // Another platform has no Meta placement.
        ->and(TrafficSource::fromUrl('https://example.com/?gclid=abc&utm_source=ig'))
        ->toMatchArray(['platform' => 'google', 'placement' => null, 'ad_id' => null]);
});

it('ignores ad id parameters that are not configured', function (): void {
    expect(TrafficSource::fromUrl('https://example.com/?tw_adid=987'))->toBeNull();
});
