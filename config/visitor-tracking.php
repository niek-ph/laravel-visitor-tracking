<?php

use NiekPH\LaravelVisitorTracking\Analytics\Models\DailyTotal;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Models\Visitor;
use NiekPH\LaravelVisitorTracking\Models\VisitorEvent;

return [
    /**
     * The name of the cookie that is used to track the visitor.
     */
    'cookie_name' => 'visitor_tag',

    /**
     * The duration of the visitor cookie in seconds.
     */
    'cookie_duration' => (60 * 60 * 24) * 365,

    /**
     * Whether client hints are enabled for better device detection. See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Client_hints
     */
    'enable_client_hints' => true,

    /**
     * The request header with the visitor's country code (ISO 3166-1 alpha-2), set by a proxy in front of
     * the application, like Cloudflare's CF-IPCountry. Stored as the visitor's country without any lookup.
     * Leave null to not read a country header.
     */
    'country_header' => 'CF-IPCountry',

    /**
     * The request header with the visitor's ip address, set by a proxy in front of the application, like
     * Cloudflare's CF-Connecting-IP. Only set this when every request passes through that proxy: a client
     * that reaches the application directly can send the header itself. When the header is missing or
     * invalid, $request->ip() is used. Leave null to always use $request->ip().
     */
    'ip_address_header' => null,

    /**
     * Whether gathering geo location for the ip address is enabled. Off by default: the lookup sends the
     * (anonymized) ip address to a third party. Uses https://seeip.org/ for collecting basic ip geo information.
     * The country from `country_header` takes precedence over the country of this lookup.
     */
    'enable_geo_ip_lookup' => false,

    /**
     * Whether the ip address is anonymized before it is queued or stored: the last byte of an IPv4
     * address (a /24 network) and the last 80 bits of an IPv6 address (a /48 network) are set to zero.
     */
    'anonymize_ip_address' => true,

    /**
     * Whether bots (crawlers, uptime monitors, link previews) are ignored entirely: no visitor and no
     * events are stored for them.
     */
    'ignore_bots' => true,

    /**
     * Whether a visitor is only stored once its browser sends the visitor cookie back. Clients that never
     * keep cookies, like most bots, then never create a visitor. The page views of the first request are
     * held in the cache and stored when the visitor returns within `pending_page_view_ttl` seconds.
     * Any other event (and VisitorTracking::identify()) stores the visitor right away.
     */
    'require_returning_visitor' => true,

    /**
     * How long, in seconds, the page views of a visitor that has not returned the cookie yet are held.
     */
    'pending_page_view_ttl' => 30 * 60,

    /**
     * Optional: page views of the same visitor and url are tracked only once within this number of
     * seconds, for example 30 * 60. Reloads and back navigation then do not count as new page views.
     * Leave null to track every page view.
     */
    'deduplicate_page_views_for' => null,

    /**
     * The cache store for pending page views and page view deduplication. Leave null for the default store.
     */
    'cache_store' => null,

    /**
     * Which part of the url is stored with each event.
     * Options: 'full' (scheme, host, path and query), 'path_with_query' or 'path'.
     */
    'url_format' => 'full',

    /**
     * Optional: You can exclude paths for the TrackPageView middleware using a uri or pattern. Example: /admin/* or /api/*
     */
    'excluded_paths' => [],

    /**
     * User ID configuration
     */
    'users' => [
        /**
         * The type of the keys of the users table, which the user_id columns refer to.
         * Options: 'bigInteger' (auto-increment), 'uuid' or 'ulid'.
         */
        'id_type' => 'bigInteger',

        /**
         * The model a visitor is linked to. Leave null to use the model of the default user provider.
         */
        'model' => null,

        /**
         * The auth guard of the users that visitors are linked to. Leave null to use the default guard.
         */
        'guard' => null,

        /**
         * The users table name (for foreign key constraint).
         * Leave null to use default 'users' table.
         */
        'table' => 'users',

        /**
         * The column name on the users table that this references.
         * Leave null to use default 'id' column.
         */
        'column' => 'id',
    ],

    /**
     * You can optionally override the model classes.
     */
    'models' => [
        'visitor' => Visitor::class,
        'visitor_event' => VisitorEvent::class,
    ],

    'database' => [
        /**
         * The type of the primary keys of the tables of the package and of the visitor_id columns.
         * Options: 'bigInteger' (auto-increment), 'uuid' (UUIDv7, ordered by time) or 'ulid'. Set it
         * before the first migration: it decides the columns. Proof of consent always has a UUIDv7.
         */
        'id_type' => 'bigInteger',

        /**
         * Optional: You can customize the database connection.
         */
        'connection' => null,

        /**
         * You can optionally override the table names.
         */
        'tables' => [
            'visitors' => 'visitors',
            'visitor_events' => 'visitor_events',
        ],
    ],

    /**
     * The cookie notice, opt-in: nothing of it runs until the site adds Consent::routes(), the
     * TrackCookieConsent middleware, <x-visitor-tracking::scripts /> and the frontend from the
     * registry. Publish its migration with the tag visitor-tracking-consent-migrations.
     */
    'consent' => [
        /**
         * The cookie with the choice of the visitor.
         */
        'cookie' => 'consent',

        /**
         * The version of the cookie statement the notice asks consent for. Raise it when a purpose
         * changes: everyone is asked again. A new service in a category already asks again by itself.
         */
        'version' => '1',

        /**
         * How many days a choice counts; then the notice asks again.
         */
        'days' => 365,

        /**
         * How many months the proof of a choice (ConsentRecord) is kept, then pruned (model:prune).
         */
        'record_retention_months' => 36,

        /**
         * Let the package prune that proof every day, on one server. Off when the site runs
         * model:prune itself: a subclass of ConsentRecord in app/Models is pruned by it.
         */
        'schedule_pruning' => true,

        /**
         * Ways to make a choice besides accept_all, reject_all and custom, such as a question after a
         * sign-up for the newsletter. Stored with the proof.
         */
        'methods' => [],

        /**
         * Where the session keeps the choice recorded in this visit, so a page records it once.
         */
        'session_key' => 'visitor_tracking_cookie_consent',

        /**
         * The auth guard whose user is stored with the proof, by users.column. Leave null for
         * users.guard.
         */
        'guard' => null,

        /**
         * Whether the visitor tracking counts visits without consent, in totals only, as a site may
         * with analytical cookies that have little effect on privacy (article 11.7a of the Dutch
         * Telecommunications Act). The statement then lists the visitor cookie as needing no
         * consent. Whether that is allowed depends on the law that applies to the site. Set false to
         * track only after consent for statistics: the package then sets no visitor cookie and
         * stores no events before it, and removes the visitor cookie when that consent is refused.
         */
        'analytics_without_consent' => true,

        /**
         * The third party scripts and pixels in the head, in the order they load, each with its id at
         * the tool. The script settings turn them off or change the id. A service
         * without an id does not load. Example:
         *
         * \NiekPH\LaravelVisitorTracking\Consent\Services\Meta::class => env('META_PIXEL_ID'),
         * \NiekPH\LaravelVisitorTracking\Consent\Services\TikTok::class => env('TIKTOK_PIXEL_ID'),
         * \NiekPH\LaravelVisitorTracking\Consent\Services\Klaviyo::class => env('KLAVIYO_PUBLIC_KEY'),
         * \NiekPH\LaravelVisitorTracking\Consent\Services\Clarity::class => env('CLARITY_PROJECT_ID'),
         * \NiekPH\LaravelVisitorTracking\Consent\Services\WebwinkelKeur::class => env('WEBWINKELKEUR_ID'),
         */
        'services' => [],

        /**
         * The site itself, as the cookie statement names it. Leave name null for the app name.
         */
        'owner' => [
            'name' => null,
            'company' => null,
            'privacy_url' => '/privacy',
        ],

        /**
         * The script settings, the page "Scripts en pixels" (Consent::scriptSettingsRoutes()).
         */
        'script_settings' => [
            /**
             * The Inertia page that shows it.
             */
            'page' => 'settings/scripts',

            /**
             * The gate that may open the script settings and turn services on and off. Leave null to
             * let the routes around Consent::scriptSettingsRoutes() decide.
             */
            'gate' => null,

            /**
             * The gate that may change the id of a service, such as one for super admins. Without one nobody may.
             */
            'change_identifiers_gate' => 'change-tracking-script-ids',

            /**
             * The auth guard of the users who change ids, to confirm their password. Leave null for the default guard.
             */
            'guard' => null,

            /**
             * The rate limit of changing an id: "attempts,minutes" or the name of a rate limiter of the site.
             */
            'throttle' => '6,1',
        ],

        'tables' => [
            'consent_records' => 'consent_records',
            'tracking_script_settings' => 'tracking_script_settings',
        ],

        'models' => [
            'consent_record' => ConsentRecord::class,
            'tracking_script_setting' => TrackingScriptSetting::class,
        ],
    ],

    /**
     * Where visits come from, and how long the raw tracking is kept. All of it is opt-in: a site that
     * only tracks visits changes nothing until it turns a part on. Publish the migration of the daily
     * totals with the tag visitor-tracking-analytics-migrations.
     */
    'analytics' => [
        /**
         * Keep the host name of the site a page view came from (www.google.com), never the full
         * address, as "referrer" in the data of the page view. TrafficSource reads it.
         */
        'record_referrer' => false,

        /**
         * Hosts that are part of the site, such as a checkout elsewhere: no referrer. Wildcards
         * work: '*.myshopify.com'. The site itself and its subdomains never count.
         */
        'internal_hosts' => [],

        /**
         * Parameters with the id of a Meta ad and where Meta showed it ({{ad.id}} and
         * {{site_source_name}} in the URL parameters of an ad), such as ['tw_adid'] and ['tw_source'].
         */
        'meta_ad_id_parameters' => [],
        'meta_placement_parameters' => [],

        /**
         * The time zone of the days of the daily totals. Null: the time zone of the app.
         */
        'timezone' => null,

        /**
         * Classes that add their own daily totals, such as products put in a cart. Each implements
         * NiekPH\LaravelVisitorTracking\Analytics\Contracts\CountsDailyTotals.
         */
        'counters' => [],

        /**
         * The full months of raw events and visitors that visitor-tracking:prune keeps besides the
         * current one. The daily totals stay. Null keeps everything.
         */
        'retention_months' => null,

        /**
         * A private disk that visitor-tracking:prune writes each month to as an anonymous gzipped
         * CSV before it deletes it, under archive_path. Null: prune only with --without-archive.
         */
        'archive_disk' => null,
        'archive_path' => 'visitor-events',

        /**
         * After how many hours visitor-tracking:minimize removes what points to a person from the
         * tracking of visitors without consent for statistics: their IP address and user agent, the
         * value of ad click ids, and the parameters below that name the recipient of an e-mail.
         */
        'minimize_after_hours' => 24,
        'recipient_parameters' => ['_kx', 'email'],

        /**
         * Let the package schedule visitor-tracking:rollup (hourly), visitor-tracking:minimize (daily)
         * and visitor-tracking:prune (monthly, only with retention_months). Off: the site schedules
         * them itself.
         */
        'schedule' => false,

        'tables' => [
            'daily_totals' => 'visitor_daily_totals',
        ],

        'models' => [
            'daily_total' => DailyTotal::class,
        ],
    ],

    'queue' => [
        /**
         * The queue on which the tracking job should be executed.
         */
        'name' => null,

        /**
         * The queue connection on which the tracking job should be executed.
         */
        'connection' => null,
    ],
];
