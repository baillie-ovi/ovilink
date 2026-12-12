# Known limitations (1.1.0-rc.1)

This is an honest list of what this release candidate does not do yet, or has not been verified to do.

## Not yet built

- **No two-factor authentication.** Strong passwords, rate limits and session revocation only. TOTP is the top security roadmap item.
- **No billing.** Entitlements and plans exist, but no payment provider is integrated (by design for self-hosting). A managed edition needs a billing adapter that sets `users.plan`.
- **No team or shared editing.** Each profile has exactly one owner account.
- **No per-link "sensitive content" interstitials, link password protection or A/B testing.**
- **Geography is country-level only, and only if a trusted proxy header (e.g. Cloudflare's `CF-IPCountry`) is configured.** OviLink ships no GeoIP database.
- **Video embeds** support YouTube, Vimeo and Spotify. Other providers need a plugin and a CSP change.
- **Translations.** The interface is English-only. Strings are not yet extracted for i18n.
- **Email content** is plain text.

## Operational caveats

- **Webhooks** are delivered at the end of the request that triggered them, without a queue or retries. On mod_php this adds up to 4 s to that request (on PHP-FPM it happens after the response is sent).
- **Pseudo-cron** runs housekeeping on about 1 in 500 requests. Busy or strict hosts should use the real cron job.
- **Custom-domain TLS** is not automatic on shared hosting. Each domain needs a certificate from the host (AutoSSL) or a Caddy on-demand TLS front end (documented).
- **Rate limits are per server.** Multi-server deployments share them through the database, but under heavy concurrency fixed windows are approximate.
- **SQLite** suits single-server installs with modest write traffic. Use PostgreSQL for large multi-user deployments.
- **Analytics** count a view on every non-bot, non-owner page load. Aggressive in-app browsers that prefetch may inflate counts slightly.

## Verification status of this release

- Unit and integration tests (38 tests, 500+ assertions) pass on **SQLite, PostgreSQL 16 and MariaDB 10.11** with PHP 8.3.
- The browser journey (`tests/e2e/journey.py`) passes against a fresh install in Chromium at desktop and mobile sizes.
- PHP 8.2 and 8.4 are covered by the CI matrix but were **not run locally** for this release.
- The **Docker image** and the **GitHub Actions workflows** are included but were **not executed** in the build environment (no Docker daemon or GitHub runner was available).
- Apache, LiteSpeed and nginx configurations are provided as examples. Only PHP's built-in server was used in testing.
- The **Ovi integrations** have not been tested against live Ovi services (see [integrations.md](integrations.md)).
- Accessibility follows WCAG 2.2 AA practice (labels, focus states, keyboard reordering, reduced motion), but no formal audit with assistive technology has been done. Custom theme colours can be set to low-contrast combinations; the editor reminds owners to check contrast but does not enforce it.

- Analytics dashboards are unchanged from 1.0 (summary, top links, referrers, devices, CSV export); richer comparison charts are planned.
- The builder has no guided first-run checklist yet; the new-profile wizard and templates are the onboarding path.
- Background video and custom fonts are uploaded files; there is no transcoding, so keep videos short and small.
- The service worker only provides installability and static-asset caching; there is no offline editing.
