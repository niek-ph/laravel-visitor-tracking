work in progress

## Cookie notice (opt-in)

A cookie notice with proof of consent, third party scripts that wait for consent, a settings page to
turn them off and a cookie statement built from what is on. Nothing of it runs until a site adds it.

1. Publish the config and the migration, and migrate:
   `php artisan vendor:publish --tag=visitor-tracking-config --tag=visitor-tracking-consent-migrations`
2. Set `visitor-tracking.consent.services` (with the id of each tool), `version` and `owner`.
3. Add `Consent::routes()` to the web routes, `TrackCookieConsent` to the web middleware after the
   session, and `<x-visitor-tracking::scripts />` to the head.
4. Share `Consent::forFrontend($request)` as the Inertia prop `consent` and
   `Inertia::once(fn () => Consent::tracking($request))` as `tracking`.
5. Optional: `Consent::scriptSettingsRoutes()` inside the routes for the managers of the site, `CookieStatement::necessary()` for the
   own cookies of the site, and a listener for `ConsentGiven`.
6. Install the browser package, with the same version as the Composer package:
   `npm install @niekph/laravel-visitor-tracking`. Wrap the layout in `CookieConsentProvider`,
   with the tools of the services the site uses:

   ```tsx
   import { CookieConsentProvider, clarityTool, klaviyoPixelTool, metaPixelTool, tiktokPixelTool } from "@niekph/laravel-visitor-tracking";

   <CookieConsentProvider locale="nl" tools={[metaPixelTool, tiktokPixelTool, klaviyoPixelTool, clarityTool]}>
   ```

   The `texts` prop changes words of the notice, or fills in another language than Dutch and English.
7. Add the components from the shadcn registry in this repository, from the tag of the version you
   installed, so they match the npm package; they import it and are yours to style:
   `npx shadcn add https://raw.githubusercontent.com/niek-ph/laravel-visitor-tracking/v1.2.0/public/r/cookie-notice.json`
   (also `cookie-statement` and `script-settings`).

The cookies a pixel sets in the browser and the server reads (`_fbp` and `_fbc` of Meta, `_ttp` of
TikTok) are left out of the cookie encryption for the services in the config, so the server gets their
value instead of null. A custom service lists its own in `serverReadableCookies()`.

### Adding an external service

The package has Meta, TikTok, Klaviyo, Clarity and WebwinkelKeur. A site adds another one, such as
Google Analytics, in four steps. It then shows up in the head, the cookie notice, the cookie
statement and the script settings by itself, and its storage is cleared after a withdrawal.

1. A class that extends `ConsentService`:

   ```php
   class GoogleAnalytics extends ConsentService
   {
       public function key(): string { return 'google_analytics'; }

       // FUNCTIONAL (content or tools of another service, such as a chat), STATISTICS or MARKETING,
       // or null for a script that needs no consent.
       public function category(): ?ConsentCategory { return ConsentCategory::STATISTICS; }

       // The id ends up inside a script: nothing else than this form gets through.
       public function identifierPattern(): string { return '/^G-[A-Z0-9]{6,12}$/'; }

       public function identifierExample(): string { return 'G-AB12CD34EF'; }

       // Every cookie and storage key, for the statement and for clearing them. A name ending in * is a prefix.
       public function storedItems(): array
       {
           return [
               StoredItem::cookie('_ga', $this->text('items._ga'), Duration::years(2)),
               StoredItem::cookie('_ga_*', $this->text('items._ga_id'), Duration::years(2)),
           ];
       }
   }
   ```

   Override `serverReadableCookies()` for cookies the browser sets and the server reads (they are
   left out of the cookie encryption), `visitorIdField()` when the tool takes the pseudonymous
   visitor id, and `supportsEvents()` when it takes no events.

2. The script in `resources/views/vendor/visitor-tracking/scripts/{key}.blade.php`. It gets
   `$scriptId` (the id), `$visitorId` (when the service links visitors) and `$consent`. It only runs
   after consent: until then it waits in a `<template>`.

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
   `label`, `description` and `identifier_label` for the script settings; `name`, `company`, `location`,
   `purpose`, `privacy_url` and `items` for the notice and the statement; optionally `note`,
   `events_description`, `visitor_linking_description` and `identifier_warning`.

4. The class with its id in `visitor-tracking.consent.services`:
   `GoogleAnalytics::class => env('GOOGLE_ANALYTICS_ID')`.

For events and for passing on a withdrawal in the browser, add a tool to `CookieConsentProvider`:

```ts
export const googleAnalyticsTool: ConsentTool = {
    key: "google_analytics",
    category: "statistics",
    applyConsent: (allowed) => window.gtag?.("consent", "update", { analytics_storage: allowed.statistics ? "granted" : "denied" }),
    track: (event) => window.gtag?.("event", event.name, { value: fromCents(event.valueInCents), currency: event.currency, ...event.properties }),
    // ConsentTool and fromCents come from @niekph/laravel-visitor-tracking.
};
```

A new service in a category asks everyone who allowed that category again, and so does a category
that had no services when they chose. The notice only asks categories that have services. Check that the texts of
the notice still hold: a third party under statistics is not "for us only".

### Categories and consent

The notice asks up to three categories, in this order: functional, statistics and marketing; a
category without services is left out of the notice and the statement. Necessary cookies need no
consent.

`analytics_without_consent` decides whether the visitor tracking counts visits before consent, in
totals only. The default `true` relies on the Dutch exemption for analytical cookies with little
effect on privacy (article 11.7a of the Telecommunications Act); check whether the law that applies
to the site allows it. With `false` the package sets no visitor cookie and stores no events until
the visitor allows statistics, and removes the visitor cookie when they refuse.

A site that already has these tables or keeps its choices elsewhere sets `session_key`,
`script_settings.throttle` (a rate limiter of its own) and `models` (subclasses of the package models)
in the config. The proof stores the user of `users.guard` by `users.column`, like the visitors table;
`identifier_changed_by` stores the key of the user of `script_settings.guard`, which may live in
another table, so it has no foreign key.

The choice goes to the server with the `locale` of the provider, so the proof and the answer use the
language of the page. Rate limits and the stored address use `ip_address_header`, and IPv6 addresses
are limited per /64 network. `script_settings.gate` optionally limits who may open the script
settings. An id in `consent.services` that does not have the form of the tool is not loaded, and the
log says so.

With `analytics_without_consent` set to `false`, refusals create no `cookie_consent` event, as nothing
is tracked without consent: count choices from `consent_records`.

Proof of consent is pruned every day after `record_retention_months`: the package schedules
`model:prune` for its model, as that command only finds the models in `app/Models` by itself.

### Events

One call sends an event to every tool that is on the page (so has consent) and that the script
settings let measure events, each in its own words: `view_item` becomes ViewContent at Meta and TikTok and
"Viewed Product" at Klaviyo. Amounts are in cents.

```ts
const { track } = useCookieConsent();

track("page_view");
track("add_to_cart", { items: [{ id: "123", name: "Jacket", priceInCents: 2295, quantity: 1 }] });
const eventId = track("lead", { valueInCents: 5000 });
track("quote_requested", { properties: { product: "123" } }); // a custom event
```

The standard events are `page_view`, `view_item`, `add_to_cart`, `begin_checkout`, `purchase`,
`lead`, `sign_up`, `contact` and `search`; any other name is passed on as a custom event. A tool that
starts after consent on the page still gets its `page_view` and `view_item`, with the same ids.

When the server sends the same event, such as through the Conversions API of Meta, create the id
on the server, pass it to `track(..., { eventId })`, and send only when
`Consent::sendsEvents('meta', $request)` is true: the service is on, the script settings let it measure events,
and the visitor allowed its category. The tool then counts the event once.

Events in the own visitor tracking are separate: extend `TrackingEvent` and call
`VisitorTracking::track(new QuoteRequested($request, ['product' => $id]))`.

Texts are in Dutch, English, German and Spanish, in the language of the request on the server and of
the `locale` prop in the browser. Override them in `lang/vendor/visitor-tracking` on the server and
with the `texts` prop in the browser, which also fills in another language. Have someone who knows
the language read the texts about consent before a site goes live in it.

### Developing

The browser package lives in `resources/js`, its tests in `tests/js` (`npm test`, `npm run typecheck`).
A release gives the Composer package and the npm package the same version:

```bash
npm version 1.2.0 -m "Versie %s"   # sets package.json, commits and tags v1.2.0
git push --follow-tags             # the tag: Packagist and the GitHub release
npm publish                        # checks the tag is on GitHub, runs the checks, builds, publishes
```

`npm publish` refuses a checkout with changes, a version without its tag on GitHub, and a prerelease
without `--tag next`. The shadcn
components live in `registry/`; rebuild `public/r` after a change with `npx shadcn build`.
