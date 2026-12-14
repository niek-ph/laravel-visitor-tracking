# Laravel Visitor Tracking

Visitor tracking for Laravel on your own database, with an optional cookie notice for Inertia React
sites.

- **Visitor tracking:** page views and your own events per visitor, in batches through a queued
  job, with bots ignored, anonymised IP addresses and a visitor linked to an account after login.
  Auto-incrementing, UUIDv7 or ULID keys, on SQLite, PostgreSQL and MySQL.
- **Cookie notice (opt-in):** proof of every choice, third party scripts and pixels that wait for
  consent, a settings page to turn them off and change their ids, a cookie statement built from
  what is on, one `track()` for events to every pixel, and texts in Dutch, English, German and
  Spanish.
- **Traffic sources and retention (opt-in):** where a visit came from, daily totals that stay when
  the raw tracking goes, minimizing the tracking of visitors without consent, and a retention with
  an anonymous archive.

It comes in three parts with one version:

| Part                 | Install                                         | What it is |
| -------------------- | ----------------------------------------------- | ---------- |
| Composer package     | `composer require niek-ph/laravel-visitor-tracking` | The server: tracking, consent, script settings, cookie statement. |
| npm package          | `npm install @niekph/laravel-visitor-tracking`   | The logic of the cookie notice in the browser and the pixels. |
| shadcn components    | `npx shadcn@latest add @visitor-tracking/...`    | The notice, the cookie statement and the script settings, copied into your site to style. |

## Installation

See the **[installation guide](INSTALLATION.md)**: visitor tracking, the cookie notice on the server
and in the browser, the shadcn components, the cookie statement and script settings pages, events
for the pixels, adding an external service, languages, the configuration and upgrading.

## Developing

- The server lives in `src`, its tests in `tests` (`composer test`, `composer analyse`, `composer format`).
  `TEST_ID_TYPE=uuid` or `ulid` runs them with string keys, and `DB_CONNECTION=pgsql` or `mysql` with
  `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` on another database.
  Run the tests on PostgreSQL and MySQL too with `DB_CONNECTION=pgsql` or `DB_CONNECTION=mysql`.
- The browser package lives in `resources/js`, its tests in `tests/js` (`npm test`, `npm run typecheck`).
- The shadcn components live in `registry/`; rebuild `public/r` after a change with `npx shadcn build`.

## Releasing

One command releases the Composer package and the npm package with the same version, from a clean,
current `main`, logged in to npm (`npm login`) and GitHub (`gh auth login`):

```bash
npm run release -- 1.2.0            # or patch, minor, major, 1.3.0-beta.1
npm run release -- 1.2.0 --dry-run  # only the checks
```

It runs Pint, PHPStan, Pest, the typecheck, the JavaScript tests and the registry build, sets the
version in `package.json`, commits "Versie 1.2.0", tags `v1.2.0` and pushes both. The tag starts the
release workflow for Packagist and the GitHub release; when that passes, it publishes to npm, a
prerelease under `next`. A plain `npm publish` checks that its version is tagged on GitHub first.

## License

MIT. See [LICENSE.md](LICENSE.md).
