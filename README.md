work in progress

## Cookie notice (opt-in)

A cookie notice with proof of consent, third party scripts that wait for consent, an admin page to
turn them off and a cookie statement built from what is on. Nothing of it runs until a site adds it.

1. Publish the config and the migration, and migrate:
   `php artisan vendor:publish --tag=visitor-tracking-config --tag=visitor-tracking-consent-migrations`
2. Set `visitor-tracking.consent.services` (with the id of each tool), `version` and `owner`.
3. Add `Consent::routes()` to the web routes, `TrackCookieConsent` to the web middleware after the
   session, and `<x-visitor-tracking::scripts />` to the head.
4. Share `Consent::forFrontend($request)` as the Inertia prop `consent` and
   `Inertia::once(fn () => Consent::tracking($request))` as `tracking`.
5. Optional: `Consent::adminRoutes()` inside the admin routes, `CookieStatement::necessary()` for the
   own cookies of the site, and a listener for `ConsentGiven`.
6. Add the frontend from the shadcn registry in this repository:
   `npx shadcn add https://raw.githubusercontent.com/niek-ph/laravel-visitor-tracking/main/public/r/cookie-notice.json`
   (also `cookie-statement`, `pixel-meta`, `pixel-tiktok`, `pixel-clarity`, `pixel-klaviyo`,
   `pixel-page-view` and `admin-tracking-scripts`), and wrap the layout in `CookieConsentProvider`.

The cookies a pixel sets in the browser and the server reads (`_fbp` and `_fbc` of Meta, `_ttp` of
TikTok) are left out of the cookie encryption for the services in the config, so the server gets their
value instead of null. A custom service lists its own in `serverReadableCookies()`.

Texts are in Dutch and English; override them in `lang/vendor/visitor-tracking`. Rebuild the
registry after a change in `registry/` with `npx shadcn build`.
