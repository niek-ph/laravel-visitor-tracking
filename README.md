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

## License

MIT. See [LICENSE.md](LICENSE.md).
