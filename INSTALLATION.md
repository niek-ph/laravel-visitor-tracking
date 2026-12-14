# Installation guide

This guide sets up `niek-ph/laravel-visitor-tracking` in a Laravel site: the visitor tracking, and
optionally the cookie notice with its browser package and shadcn components, and the daily totals
and retention of the raw tracking. Follow the parts in order; part 1 is enough for visitor tracking
without a cookie notice.

- [Requirements](#requirements)
- [1. Visitor tracking](#1-visitor-tracking)
- [2. The cookie notice on the server](#2-the-cookie-notice-on-the-server)
- [3. The cookie notice in the browser](#3-the-cookie-notice-in-the-browser)
- [4. The shadcn components](#4-the-shadcn-components)
- [5. The cookie statement page](#5-the-cookie-statement-page)
- [6. The script settings page](#6-the-script-settings-page)
- [7. Events for the pixels](#7-events-for-the-pixels)
- [8. Adding an external service](#8-adding-an-external-service)
- [9. Languages and texts](#9-languages-and-texts)
- [10. Configuration reference](#10-configuration-reference)
- [11. Upgrading](#11-upgrading)
- [12. Before going live](#12-before-going-live)
- [13. Traffic sources, daily totals and retention](#13-traffic-sources-daily-totals-and-retention)
- [Troubleshooting](#troubleshooting)

## Requirements

- PHP 8.4 or 8.5, Laravel 12 or 13, and a queue worker: events are stored by a queued job.
- PostgreSQL, MySQL, MariaDB or SQLite.
- For the cookie notice: Inertia v2 or v3 with React 18 or 19, Tailwind, and shadcn (a
  `components.json` in the site).

## 1. Visitor tracking

Install the Composer package, publish its config and migration, and migrate:

```bash
composer require niek-ph/laravel-visitor-tracking
php artisan vendor:publish --tag=visitor-tracking-config --tag=visitor-tracking-migrations
php artisan migrate
```

**UUID or ULID keys.** By default the tables of the package have auto-incrementing keys. For a site
with UUIDs, set both types in `config/visitor-tracking.php` before you migrate, as they decide the
columns:

```php
'users' => ['id_type' => 'uuid', /* ... */],       // the keys of your users table
'database' => ['id_type' => 'uuid', /* ... */],    // the keys of the package's tables
```

With `uuid` every table of the package (visitors, events, script settings and daily totals) gets
UUIDv7 keys, which are ordered by time, and `visitor_id` and `user_id` become UUID columns; `ulid`
works the same way. Proof of consent always has a UUIDv7 as its consent id. The tests run with all
three key types on SQLite, PostgreSQL and MySQL.

Track page views by adding the middleware to the web group in `bootstrap/app.php`:

```php
use NiekPH\LaravelVisitorTracking\Middleware\TrackPageView;

->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [TrackPageView::class]);
})
```

Every visitor gets the cookie `visitor_tag`; page views and other events go to the tables
`visitors` and `visitor_events` through a queued job. `config/visitor-tracking.php` explains every
option, such as `excluded_paths`, `ignore_bots`, `anonymize_ip_address` and `ip_address_header`
(set it to `CF-Connecting-IP` behind Cloudflare, only when every request passes through it). The
cookie notice uses that header too, for the shortened address in the proof and for the rate limit on
choices, which counts IPv6 addresses per /64 network.

Two calls a site often adds, in a service provider or after logging in:

```php
use NiekPH\LaravelVisitorTracking\VisitorTracking;

// Skip requests that should not count, such as those of staff.
VisitorTracking::trackWhen(fn (Request $request) => ! $request->user()?->is_staff);

// Link the visitor to the account that just logged in.
VisitorTracking::identify($request, $user->id);
```

## 2. The cookie notice on the server

The cookie notice is off until you add it. Publish its migration (two tables: `consent_records` for
the proof of every choice and `tracking_script_settings` for the script settings) and migrate:

```bash
php artisan vendor:publish --tag=visitor-tracking-consent-migrations
php artisan migrate
```

### Configure the services

In `config/visitor-tracking.php`, under `consent`, list the third party scripts the site uses, in the
order they load, each with its id at the tool. A service without an id does not load.

```php
use NiekPH\LaravelVisitorTracking\Consent\Services\Clarity;
use NiekPH\LaravelVisitorTracking\Consent\Services\Klaviyo;
use NiekPH\LaravelVisitorTracking\Consent\Services\Meta;
use NiekPH\LaravelVisitorTracking\Consent\Services\TikTok;
use NiekPH\LaravelVisitorTracking\Consent\Services\WebwinkelKeur;

'consent' => [
    'version' => env('CONSENT_VERSION', '1'),

    'services' => [
        WebwinkelKeur::class => env('WEBWINKELKEUR_ID'),
        Meta::class => env('META_PIXEL_ID'),
        TikTok::class => env('TIKTOK_PIXEL_ID'),
        Klaviyo::class => env('KLAVIYO_PUBLIC_KEY'),
        Clarity::class => env('CLARITY_PROJECT_ID'),
    ],

    'owner' => [
        'name' => 'Your Shop',
        'company' => 'Your Shop B.V.',
        'privacy_url' => '/privacy',
    ],

    // ...
],
```

Raise `version` whenever a purpose in the cookie statement changes: everyone is asked again. A new
service asks everyone who allowed its category again by itself. See
[the configuration reference](#10-configuration-reference) for the other options, and
[the legal note](#12-before-going-live) about `analytics_without_consent`.

### Routes, middleware and the head

Add the route a choice is posted to, inside the web routes (`routes/web.php`):

```php
use NiekPH\LaravelVisitorTracking\Consent\Consent;

Consent::routes(); // POST /cookie-consent, named cookie-consent.store
```

Record the choice with the visitor by adding the consent middleware after `TrackPageView`:

```php
use NiekPH\LaravelVisitorTracking\Consent\Http\Middleware\TrackCookieConsent;

$middleware->web(append: [TrackPageView::class, TrackCookieConsent::class]);
```

Put the scripts in the head of `resources/views/app.blade.php`, before `@vite`. A script that needs
consent the visitor did not give is an inert `<template>` until they give it:

```blade
<head>
    ...
    <x-visitor-tracking::scripts />
    @vite(...)
</head>
```

### Share the choice with the frontend

In `app/Http/Middleware/HandleInertiaRequests.php`:

```php
use NiekPH\LaravelVisitorTracking\Consent\Consent;

public function share(Request $request): array
{
    return [
        ...parent::share($request),
        // On every visit: the notice follows the script settings right away.
        'consent' => fn () => Consent::forFrontend($request),
        // Once: which tools get events, and the visitor id for Clarity. On Inertia v2 without
        // Inertia::once, share it as a closure.
        'tracking' => Inertia::once(fn () => Consent::tracking($request)),
    ];
}
```

### Do what only the site does with a choice

Listen to `ConsentGiven` for anything of the site itself, such as linking the device to an account:

```php
use Illuminate\Support\Facades\Event;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\Events\ConsentGiven;

Event::listen(function (ConsentGiven $event) {
    if (! $event->consent->allows(ConsentCategory::STATISTICS)) {
        // For example: stop linking this visitor to an account.
    }
});
```

## 3. The cookie notice in the browser

Install the browser package, with the same version as the Composer package:

```bash
npm install @niekph/laravel-visitor-tracking
```

Wrap the layout of the site in `CookieConsentProvider`, with the tools of the services the site uses.
A tool passes the choice to its pixel and sends it events:

```tsx
import { CookieConsentProvider, clarityTool, klaviyoPixelTool, metaPixelTool, tiktokPixelTool } from "@niekph/laravel-visitor-tracking";
import { CookieNotice } from "@/components/cookie-notice";

export default function SiteLayout({ children }: { children: React.ReactNode }) {
    return (
        <CookieConsentProvider
            locale="nl"
            endpoint="/cookie-consent"
            statementUrl="/cookies"
            tools={[metaPixelTool, tiktokPixelTool, klaviyoPixelTool, clarityTool]}
        >
            {children}
            <CookieNotice />
        </CookieConsentProvider>
    );
}
```

| Prop           | Default            | What it does                                                                 |
| -------------- | ------------------ | ---------------------------------------------------------------------------- |
| `endpoint`     | `/cookie-consent`  | Where a choice goes; use your route if `Consent::routes()` has another uri.  |
| `statementUrl` | `/cookies`         | The cookie statement page, for the links in the notice.                      |
| `locale`       | Dutch              | `nl`, `en`, `de` or `es`; also stored with the proof.                         |
| `tools`        | none               | The pixels on the page: `metaPixelTool`, `tiktokPixelTool`, `klaviyoPixelTool`, `clarityTool`, or your own. |
| `currency`     | `EUR`              | The currency of events without one.                                          |
| `texts`        | none               | Words of the notice to change, see [Languages and texts](#9-languages-and-texts). |

`useCookieConsent()` gives the choice, `openSettings()`, `track()` and more inside the provider.

## 4. The shadcn components

The notice, the cookie statement and the script settings are shadcn components that are copied
into the site, so you style them like your own. They import the browser package for their logic.

Add the registry to `components.json`, with the tag of the version you installed:

```json
{
    "registries": {
        "@visitor-tracking": "https://raw.githubusercontent.com/niek-ph/laravel-visitor-tracking/v1.2.0/public/r/{name}.json"
    }
}
```

Then add the components the site uses:

```bash
npx shadcn@latest add @visitor-tracking/cookie-notice @visitor-tracking/cookie-statement @visitor-tracking/script-settings
```

| Component          | Files in `@/components`                              | Use                                          |
| ------------------ | ---------------------------------------------------- | -------------------------------------------- |
| `cookie-notice`    | `cookie-notice.tsx`, `cookie-settings-button.tsx`    | `<CookieNotice />` in the layout, `<CookieSettingsButton />` in the footer, so changing a choice is as easy as making it. |
| `cookie-statement` | `cookie-statement.tsx`                               | `<CookieStatement categories={...} />` on the cookie statement page. |
| `script-settings`  | `script-settings.tsx`, `script-identifier-dialog.tsx` | `<ScriptSettings {...props} />` on the script settings page. |

shadcn also installs the shadcn components they need (button, dialog, switch, alert, badge, input,
label) and the npm packages `@niekph/laravel-visitor-tracking`, `@inertiajs/react` and
`lucide-react`.

## 5. The cookie statement page

The statement lists every cookie per category and service, built from the services that are on, so
it never names a service that is off. Register the own cookies of the site in a service provider:

```php
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

CookieStatement::necessary(fn () => [
    StoredItem::cookie('cart', __('Remembers your cart.'), Duration::days(30)),
    StoredItem::localStorage('dismissed_popup', __('Remembers the pop-up you closed.')),
    StoredItem::cookie('remember_web_*', __('Keeps you logged in.'), Duration::days(400)),
]);
```

The consent cookie, the session, `XSRF-TOKEN` and the visitor cookie are listed by the package. A
name ending in `*` is a prefix.

Render the page:

```php
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;

Route::get('/cookies', fn (CookieStatement $statement) => Inertia::render('cookies', [
    'categories' => $statement->categories(),
]))->name('cookies');
```

```tsx
import type { CookieStatementCategory } from "@niekph/laravel-visitor-tracking";
import { CookieStatement } from "@/components/cookie-statement";

export default function Cookies({ categories }: { categories: CookieStatementCategory[] }) {
    return <CookieStatement categories={categories} />;
}
```

In other texts, such as the privacy statement, `fillServices()` fills in the services of a category:
`%%services:marketing%%` becomes "Meta (Facebook en Instagram) en TikTok", and a line about a category
without services is left out.

```php
$privacy = resolve(CookieStatement::class)->fillServices($markdown);
```

## 6. The script settings page

On "Scripts en pixels" the managers of the site turn services on and off, choose whether a tool gets
events and the visitor id, and change the id of a tool. Register the routes inside the routes for
the managers, which decide who may open it:

```php
Route::middleware('auth')->prefix('admin/settings')->name('admin.settings.')->group(function () {
    Consent::scriptSettingsRoutes(); // scripts.edit, scripts.update, scripts.identifier.update
});
```

Changing an id needs the gate `change-tracking-script-ids` and the password of the user. Define it,
for example in `AppServiceProvider`:

```php
Gate::define('change-tracking-script-ids', fn (User $user) => $user->is_admin);
```

The page is rendered as the Inertia page `settings/scripts` (`consent.script_settings.page`). Create
it, inside the layout of the managers:

```tsx
import type { ScriptSettingsPageProps } from "@niekph/laravel-visitor-tracking";
import { ScriptSettings } from "@/components/script-settings";

export default function ScriptSettingsPage(props: ScriptSettingsPageProps) {
    return <ScriptSettings {...props} />;
}
```

After saving, the page flashes an Inertia `toast` (`{ type: "success", message }`). Extend
`TrackingScriptController` and override `flash()` for another kind of message.

## 7. Events for the pixels

One call sends an event to every tool that has consent and that the script settings let measure
events, each in its own words: `view_item` becomes ViewContent at Meta and TikTok and "Viewed
Product" at Klaviyo. Amounts are in cents.

```tsx
const { track } = useCookieConsent();

track("page_view");
track("view_item", { items: [{ id: "123", name: "Jacket", priceInCents: 2995 }] });
track("add_to_cart", { items: [{ id: "123-m", name: "Jacket", priceInCents: 2995, quantity: 1 }] });
track("lead", { valueInCents: 5000 });
track("quote_requested", { properties: { product: "123" } }); // a custom event
```

The standard events are `page_view`, `view_item`, `add_to_cart`, `begin_checkout`, `purchase`,
`lead`, `sign_up`, `contact` and `search`. A tool that starts after consent on the page still gets
that page's `page_view` and `view_item`, with the same ids.

When the server sends the same event too, such as through the Conversions API of Meta, create the
event id on the server, pass it to the page, and send it with both:

```php
use NiekPH\LaravelVisitorTracking\Consent\Consent;

$eventId = (string) Str::uuid();

if (Consent::sendsEvents('meta', $request)) {
    // Send the event to the Conversions API with $eventId.
}

return Inertia::render('product', [..., 'eventId' => $eventId]);
```

```tsx
useEffect(() => {
    track("view_item", { items: [item] }, { eventId });
}, [eventId]);
```

`Consent::sendsEvents()` is true when the service is on, may measure events, and the visitor allowed
its category. The cookies Meta and TikTok set in the browser for this (`_fbp`, `_fbc`, `_ttp`) are left
out of Laravel's cookie encryption by the package, so the server can read them.

Events of the own visitor tracking are separate from the pixels:

```php
class QuoteRequested extends TrackingEvent
{
    public function getName(): string
    {
        return 'quote_requested';
    }
}

VisitorTracking::track(new QuoteRequested($request, ['product' => $product->id]));
```

## 8. Adding an external service

A service the package does not have, such as Google Analytics, takes four steps. It then shows up in
the head, the notice, the statement and the script settings by itself, and its storage is cleared
after a withdrawal.

1. A class that extends `ConsentService`:

   ```php
   use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
   use NiekPH\LaravelVisitorTracking\Consent\Duration;
   use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;
   use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

   class GoogleAnalytics extends ConsentService
   {
       public function key(): string { return 'google_analytics'; }

       // FUNCTIONAL (content or tools of another service, such as a chat), STATISTICS or
       // MARKETING, or null for a script that needs no consent.
       public function category(): ?ConsentCategory { return ConsentCategory::STATISTICS; }

       // The id ends up inside a script: only this form gets through.
       public function identifierPattern(): string { return '/^G-[A-Z0-9]{6,12}$/'; }

       public function identifierExample(): string { return 'G-AB12CD34EF'; }

       public function storedItems(): array
       {
           return [
               StoredItem::cookie('_ga', $this->text('items._ga'), Duration::years(2)),
               StoredItem::cookie('_ga_*', $this->text('items._ga_id'), Duration::years(2)),
           ];
       }
   }
   ```

   Override `serverReadableCookies()` for cookies the browser sets and the server reads,
   `visitorIdField()` when the tool takes the pseudonymous visitor id, and `supportsEvents()` when it
   takes no events.

2. The script in `resources/views/vendor/visitor-tracking/scripts/google_analytics.blade.php`. It
   gets `$scriptId`, `$visitorId` (when the service links visitors) and `$consent`:

   ```blade
   <script async src="https://www.googletagmanager.com/gtag/js?id={{ $scriptId }}"></script>
   <script>
       window.dataLayer = window.dataLayer || [];
       function gtag(){dataLayer.push(arguments);}
       gtag('js', new Date());
       gtag('config', @json($scriptId));
   </script>
   ```

3. The texts in `lang/vendor/visitor-tracking/{locale}/services.php`, under the key of the service:
   `label`, `description` and `identifier_label` for the script settings; `name`, `company`,
   `location`, `purpose`, `privacy_url` and `items` for the notice and the statement; optionally
   `note`, `events_description`, `visitor_linking_description` and `identifier_warning`.

4. The class with its id in `consent.services`: `GoogleAnalytics::class => env('GOOGLE_ANALYTICS_ID')`.

For events and for passing on a withdrawal in the browser, add a tool to the provider:

```ts
import type { ConsentTool } from "@niekph/laravel-visitor-tracking";
import { fromCents } from "@niekph/laravel-visitor-tracking";

const gtag = (...args: unknown[]) => (window as { gtag?: (...args: unknown[]) => void }).gtag?.(...args);

export const googleAnalyticsTool: ConsentTool = {
    key: "google_analytics",
    category: "statistics",
    applyConsent: (allowed) => gtag("consent", "update", { analytics_storage: allowed.statistics ? "granted" : "denied" }),
    track: (event) => gtag("event", event.name, { value: fromCents(event.valueInCents), currency: event.currency, ...event.properties }),
};
```

Check that the texts of the notice still hold: a third party under statistics is not "for us only".

## 9. Languages and texts

The texts are in Dutch, English, German and Spanish: on the server in the language of the request,
in the browser in the language of the `locale` prop, which also goes to the server with a choice.

- **Server:** publish the translations with `php artisan vendor:publish --tag=visitor-tracking-translations`,
  or add only the lines you change to `lang/vendor/visitor-tracking/{locale}/consent.php` or
  `services.php`. For example, name your own cookies under `categories.necessary.description`.
- **Browser:** pass the words to change, or a whole other language, with the `texts` prop:

  ```tsx
  <CookieConsentProvider locale="nl" texts={{ bannerTitle: "Cookies?", bannerStatisticsOwn: "..." }}>
  ```

- **Scripts:** publish the views with `php artisan vendor:publish --tag=visitor-tracking-views` to
  change a script in the head.

## 10. Configuration reference

All under `consent` in `config/visitor-tracking.php`.

| Key                         | Default                             | What it does |
| --------------------------- | ----------------------------------- | ------------ |
| `cookie`                    | `consent`                           | The cookie with the choice. |
| `version`                   | `1`                                 | The version of the cookie statement; raising it asks everyone again. |
| `days`                      | `365`                               | How long a choice counts. |
| `record_retention_months`   | `36`                                | How long proof is kept; the package prunes it every day. |
| `schedule_pruning`          | `true`                              | Let the package prune proof every day on one server; turn it off when the site runs `model:prune` itself with a subclass in `app/Models`. |
| `methods`                   | `[]`                                | Ways to choose besides accept all, reject all and custom, such as a question after a newsletter sign-up. |
| `session_key`               | `visitor_tracking_cookie_consent`   | Where the session keeps the choice recorded in a visit. |
| `guard`                     | `null` (users.guard)                | The guard whose user is stored with the proof. |
| `analytics_without_consent` | `true`                              | Whether the visitor tracking counts visits before consent, in totals only. |
| `services`                  | `[]`                                | The services in the head, with their ids. |
| `owner`                     | app name, `/privacy`                | The site as the statement names it. |
| `script_settings.page`      | `settings/scripts`                  | The Inertia page of the script settings. |
| `script_settings.gate`      | `null`                              | Optionally, the gate that may open the script settings. |
| `script_settings.change_identifiers_gate` | `change-tracking-script-ids` | The gate that may change an id. |
| `script_settings.guard`     | `null` (default guard)              | The guard of the managers, to confirm their password. |
| `script_settings.throttle`  | `6,1`                               | The rate limit of changing an id, or the name of a rate limiter. |
| `tables`, `models`          | package tables and models           | Other tables, or subclasses of the models. |

## 11. Upgrading

Keep the Composer package and the npm package on the same version:

```bash
composer update niek-ph/laravel-visitor-tracking
npm install @niekph/laravel-visitor-tracking@<version>
```

Logic and bug fixes in the browser come with the npm package. The shadcn components are your own
copies: to take a new version of one, set the tag in `components.json` to the new version, look at
the changes first and then overwrite:

```bash
npx shadcn@latest add @visitor-tracking/cookie-notice --diff
npx shadcn@latest add @visitor-tracking/cookie-notice --overwrite
```

## 12. Before going live

- **Analytics without consent.** With `analytics_without_consent` set to `true` (the default) the
  visitor tracking counts visits before consent, in totals only. That relies on the Dutch exemption
  for analytical cookies with little effect on privacy (article 11.7a of the Telecommunications
  Act); other countries, such as Germany, may not allow it. Check the law that applies to the site.
  With `false` the package sets no visitor cookie and stores no events before consent for
  statistics, and removes the visitor cookie without it. Refusals then create no `cookie_consent`
  event, so count choices from `consent_records`.
- **Texts.** Check that the notice and the statement say what the site does, and have someone who
  knows the language read the texts about consent in every language the site uses.
- **Statement.** Register every own cookie and storage key with `CookieStatement::necessary()`.
- **Scheduler and queue.** Run the scheduler (pruning of proof) and a queue worker (events).
- **Retention.** Decide how long the raw tracking stays and tell it in the privacy statement (part 13).

## 13. Traffic sources, daily totals and retention

Each piece is opt-in and works with or without the cookie notice.

### Where a visit came from

Turn on `analytics.record_referrer` and every page view keeps the host name of the site it came
from (`www.google.com`), never the full address, in its data as `referrer`. The site itself and its
subdomains never count; list other hosts that belong to the site, such as a checkout elsewhere:

```php
'analytics' => [
    'record_referrer' => true,
    'internal_hosts' => ['*.myshopify.com', 'checkout.shopify.com'],
    // Optional: the id of a Meta ad and where it showed, from your URL parameters.
    'meta_ad_id_parameters' => ['tw_adid'],
    'meta_placement_parameters' => ['tw_source'],
],
```

`TrafficSource::fromEvent($event->url, $event->data)` then tells where a visit came from: an ad (by
the click id of Meta, TikTok, Google or Microsoft), a campaign link (`utm_*`), a search engine,
social media, e-mail, another site, or `null` for direct. The channel names are translated in
`lang/vendor/visitor-tracking/{locale}/analytics.php`.

With the cookie notice, a full page load also keeps which scripts its head got, as `scripts`.

### Who may be shown one by one

With the cookie notice, `VisitorConsent` tells from when a visitor may be shown one by one in an
overview: from the start of the visit in which they allowed statistics, until they withdraw it.
Without it a visitor should only count in totals. Bots always show.

```php
$since = app(VisitorConsent::class)->statisticsSince($visitorIds);

VisitorEvent::query()->tap(fn ($query) => VisitorConsent::constrain($query, $since))->get();
```

The visitor model has the scopes `withStatisticsConsent()`, `withoutStatisticsConsent()`,
`withMarketingConsent()` and `withConsentChoice()`, by the latest choice of each visitor.

### Daily totals

Publish and run the migration of the totals:

```bash
php artisan vendor:publish --tag=visitor-tracking-analytics-migrations
php artisan migrate
```

`php artisan visitor-tracking:rollup` counts today and yesterday again into `visitor_daily_totals`:
new visitors and bots, visitors per device, browser, country and platform, events per name, and page
views and visitors per path. The first run counts every day since the first visitor. Days follow
`analytics.timezone`. Read them with `DailyTotals`, which counts today live:

```php
$totals = app(DailyTotals::class);

$totals->perDay(DailyTotals::PAGE_VIEWS, '/pricing', $dates);
$totals->sumPerDimension(DailyTotals::EVENTS, from: '2026-01-01');
```

Count your own totals, such as products put in a cart, with a class in `analytics.counters` that
implements `CountsDailyTotals` and returns rows of `metric`, `dimension` and `value` for a day.

### Minimizing and retention

- `php artisan visitor-tracking:minimize` removes, after `analytics.minimize_after_hours`, what points
  to a person from the tracking of visitors without consent for statistics: the IP address and user
  agent of the visitor, the value of ad click ids in their links, and the parameters in
  `analytics.recipient_parameters` that name the recipient of an e-mail. Totals stay the same.
- `php artisan visitor-tracking:prune` keeps the current month plus `analytics.retention_months`
  full months. An older month first gets its daily totals, is then written as an anonymous gzipped
  CSV to `analytics.archive_disk` (a private disk) and is then deleted, with the visitors that left
  before it. Without a disk it stops, unless you pass `--without-archive`; without a retention it
  removes nothing. Visitors with an account stay; to keep more, override the scope in your visitor
  model:

```php
public function scopeExpired(Builder $query, \DateTimeInterface $before): void
{
    parent::scopeExpired($query, $before);

    $query->whereDoesntHave('carts');
}
```

Set `analytics.schedule` to `true` to let the package schedule the rollup every hour, the minimizing
every day and the pruning every month, or schedule the commands yourself. `RetentionOverview` gives
the terms the cleanups keep, for a page about retention.

| Key                          | Default                | What it does |
| ---------------------------- | ---------------------- | ------------ |
| `record_referrer`            | `false`                | Keep the host of the site a page view came from. |
| `internal_hosts`             | `[]`                   | Hosts that belong to the site; wildcards work. |
| `meta_ad_id_parameters`      | `[]`                   | Parameters with the id of a Meta ad. |
| `meta_placement_parameters`  | `[]`                   | Parameters with where Meta showed an ad. |
| `timezone`                   | `null` (app time zone) | The time zone of the days of the totals. |
| `counters`                   | `[]`                   | Classes that add their own daily totals. |
| `retention_months`           | `null` (keep all)      | Full months of raw tracking kept besides the current one. |
| `archive_disk`, `archive_path` | `null`, `visitor-events` | Where a month is archived before it is deleted. |
| `minimize_after_hours`       | `24`                   | When the tracking of visitors without consent is minimized. |
| `recipient_parameters`       | `['_kx', 'email']`     | Link parameters that name the recipient of an e-mail. |
| `schedule`                   | `false`                | Let the package schedule the three commands. |
| `tables`, `models`           | `visitor_daily_totals` | Another table, or a subclass of the model. |

## Troubleshooting

- **The notice shows on every page.** The prop `consent` is not shared; the console says so.
- **A script does not load.** It has no id, its id from the config does not have the form of the
  tool (the log says so), or it is turned off in the script settings.
- **No events reach a pixel.** "Events meten" is off for it, the visitor did not allow its
  category, or its tool is not in the `tools` prop.
- **The server reads `_fbp` as null.** Meta is not in `consent.services`, so its cookies are not
  left out of the cookie encryption.
- **`npm install` cannot find `@niekph/laravel-visitor-tracking@^x`.** The registry tag in
  `components.json` is newer than the released npm package, or the other way around: use the same
  version for both.
