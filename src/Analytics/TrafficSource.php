<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Illuminate\Support\Str;

/**
 * Where a visit came from. First the address of a page view: the click id an ad platform adds to
 * its links (fbclid, ttclid, gclid, msclkid), or a campaign link (utm_*). Else the site the visitor
 * came from, which TrackPageView keeps as a host name only: a search engine, social media, a mail
 * service or another site. Nothing of either means direct or unknown.
 *
 * An ad tells its campaign, ad set and ad when its link carries them: utm_campaign, utm_term and
 * utm_content. The id of a Meta ad and where Meta showed it come from the parameters in
 * visitor-tracking.analytics.meta_ad_id_parameters and meta_placement_parameters.
 *
 * @phpstan-type Source array{channel: string, kind: string, platform: string|null, source: string|null, medium: string|null, campaign: string|null, term: string|null, content: string|null, ad_id: string|null, placement: string|null}
 */
final class TrafficSource
{
    /** Paid: a click on an ad. */
    public const string KIND_AD = 'ad';

    /** A link with utm parameters, such as a newsletter or a post. */
    public const string KIND_CAMPAIGN = 'campaign';

    public const string KIND_SEARCH = 'search';

    public const string KIND_SOCIAL = 'social';

    public const string KIND_EMAIL = 'email';

    /** A link on another site. */
    public const string KIND_REFERRAL = 'referral';

    /**
     * The click id an ad platform adds to its links, with the platform it stands for.
     */
    public const array CLICK_IDS = [
        'fbclid' => 'meta',
        'ttclid' => 'tiktok',
        'gclid' => 'google',
        'gbraid' => 'google',
        'wbraid' => 'google',
        'msclkid' => 'microsoft',
    ];

    /**
     * Where Meta showed an ad, as {{site_source_name}} fills it in.
     *
     * @var array<string, string>
     */
    private const array META_PLACEMENTS = [
        'fb' => 'Facebook',
        'ig' => 'Instagram',
        'msg' => 'Messenger',
        'an' => 'Audience Network',
    ];

    /**
     * Sites by their host name, with their channel and kind; the first match counts. A name that
     * ends in a dot matches any domain of it (google. is google.com, www.google.nl and
     * news.google.com); another name matches itself and its subdomains (t.co, x.com). A channel of
     * null is the e-mail channel, in the language of the request.
     *
     * @var array<string, array{0: string|null, 1: string}>
     */
    private const array SITES = [
        // Mail before Google: Gmail is mail.google.com.
        'mail.' => [null, self::KIND_EMAIL],
        'com.google.android.gm' => [null, self::KIND_EMAIL],
        'outlook.' => [null, self::KIND_EMAIL],
        'klaviyo.com' => [null, self::KIND_EMAIL],
        'google.' => ['Google', self::KIND_SEARCH],
        'com.google.android.googlequicksearchbox' => ['Google', self::KIND_SEARCH],
        'bing.' => ['Bing', self::KIND_SEARCH],
        'duckduckgo.' => ['DuckDuckGo', self::KIND_SEARCH],
        'ecosia.' => ['Ecosia', self::KIND_SEARCH],
        'yahoo.' => ['Yahoo', self::KIND_SEARCH],
        'startpage.' => ['Startpage', self::KIND_SEARCH],
        'instagram.' => ['Instagram', self::KIND_SOCIAL],
        'facebook.' => ['Facebook', self::KIND_SOCIAL],
        'fb.' => ['Facebook', self::KIND_SOCIAL],
        'tiktok.' => ['TikTok', self::KIND_SOCIAL],
        'pinterest.' => ['Pinterest', self::KIND_SOCIAL],
        'youtube.' => ['YouTube', self::KIND_SOCIAL],
        'linkedin.' => ['LinkedIn', self::KIND_SOCIAL],
        'whatsapp.' => ['WhatsApp', self::KIND_SOCIAL],
        't.co' => ['X', self::KIND_SOCIAL],
        'x.com' => ['X', self::KIND_SOCIAL],
        'twitter.' => ['X', self::KIND_SOCIAL],
    ];

    /**
     * The channel of an ad platform, such as "Meta-advertentie", in the language of the request.
     */
    public static function adChannel(string $platform): string
    {
        return __("visitor-tracking::analytics.channels.{$platform}_ad");
    }

    /**
     * The query parameters that mark an address as coming from an ad or a campaign link.
     *
     * @return list<string>
     */
    public static function parameters(): array
    {
        return [...array_keys(self::CLICK_IDS), ...self::metaAdIdParameters(), 'utm_source'];
    }

    /**
     * The source of an event: its address first, else the site it came from. Null for direct or
     * unknown.
     *
     * @param  array<mixed>|null  $data
     * @return Source|null
     */
    public static function fromEvent(?string $url, ?array $data): ?array
    {
        return self::fromUrl($url) ?? self::fromReferrer(is_string($data['referrer'] ?? null) ? $data['referrer'] : null);
    }

    /**
     * Null for an address without a click id or campaign link.
     *
     * @return Source|null
     */
    public static function fromUrl(?string $url): ?array
    {
        if ($url === null || ! str_contains($url, '?')) {
            return null;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $parameter = fn (string $key): ?string => is_string($query[$key] ?? null) && $query[$key] !== ''
            ? Str::limit($query[$key], 100)
            : null;

        $adId = array_find(array_map($parameter, self::metaAdIdParameters()), fn (?string $id): bool => $id !== null);
        // A Meta ad id also tells a Meta ad when the browser dropped the fbclid (Safari can).
        $platform = array_find(self::CLICK_IDS, fn (string $platform, string $clickId): bool => $parameter($clickId) !== null)
            ?? ($adId !== null ? 'meta' : null);

        if ($platform === null && $parameter('utm_source') === null) {
            return null;
        }

        $placement = null;

        if ($platform === 'meta') {
            $placementValue = array_find(array_map($parameter, [...self::metaPlacementParameters(), 'utm_source']), fn (?string $value): bool => $value !== null);
            $placement = self::META_PLACEMENTS[Str::lower($placementValue ?? '')] ?? null;
        }

        return [
            'channel' => $platform !== null ? self::adChannel($platform) : __('visitor-tracking::analytics.channels.campaign'),
            'kind' => $platform !== null ? self::KIND_AD : self::KIND_CAMPAIGN,
            'platform' => $platform,
            'source' => $parameter('utm_source'),
            'medium' => $parameter('utm_medium'),
            'campaign' => $parameter('utm_campaign'),
            // The ad set and the ad, by the URL parameters of Meta (utm_term and utm_content).
            'term' => $parameter('utm_term'),
            'content' => $parameter('utm_content'),
            'ad_id' => $adId,
            'placement' => $placement,
        ];
    }

    /**
     * The site a visitor came from, by its host name.
     *
     * @return Source|null
     */
    public static function fromReferrer(?string $host): ?array
    {
        if ($host === null || $host === '') {
            return null;
        }

        $bare = Str::after(Str::lower($host), 'www.');
        $site = array_find_key(self::SITES, fn (array $site, string $name): bool => str_ends_with($name, '.')
            ? str_starts_with($bare, $name) || str_contains($bare, '.'.$name)
            : $bare === $name || str_ends_with($bare, '.'.$name));
        [$channel, $kind] = $site !== null ? self::SITES[$site] : [$bare, self::KIND_REFERRAL];

        return [
            'channel' => $channel ?? __('visitor-tracking::analytics.channels.email'),
            'kind' => $kind,
            'platform' => null,
            'source' => $bare,
            'medium' => null,
            'campaign' => null,
            'term' => null,
            'content' => null,
            'ad_id' => null,
            'placement' => null,
        ];
    }

    /**
     * The host name of the site a request came from, when it is another site: what a page view
     * keeps of the Referer header. Null for the site itself, its subdomains, the hosts in
     * visitor-tracking.analytics.internal_hosts (such as a checkout elsewhere), or without a Referer.
     */
    public static function referrerHost(?string $referer, string $ownHost): ?string
    {
        $host = is_string($referer) ? parse_url($referer, PHP_URL_HOST) : null;

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = Str::lower($host);
        $own = Str::after(Str::lower($ownHost), 'www.');

        $internal = Str::after($host, 'www.') === $own
            || str_ends_with($host, '.'.$own)
            || Str::is((array) config('visitor-tracking.analytics.internal_hosts', []), $host);

        return $internal ? null : Str::limit($host, 100, '');
    }

    /**
     * @return list<string>
     */
    private static function metaAdIdParameters(): array
    {
        return array_values((array) config('visitor-tracking.analytics.meta_ad_id_parameters', []));
    }

    /**
     * @return list<string>
     */
    private static function metaPlacementParameters(): array
    {
        return array_values((array) config('visitor-tracking.analytics.meta_placement_parameters', []));
    }
}
