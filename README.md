<div align="center">

<img src="public/assets/img/favicon.svg" width="64" height="64" alt="">

# OviLink

**A beautiful, privacy-first, open-source link-in-bio platform you can host anywhere PHP runs.**

One link for everything you make. Fourteen distinct themes, a drag-and-drop builder with a live preview, your own domain and honest analytics, with no cookies on your visitors.

[Install](docs/installation.md) · [Deploy](docs/deployment.md) · [Blocks & plugins](docs/blocks.md) · [API](docs/api.md) · [Architecture](docs/architecture.md) · [Security](docs/security.md)

By [Ovi](https://links.ovistack.co), a Modulus Group brand · MIT licence

</div>

![The OviLink builder: block list on the left, live phone preview on the right](docs/screenshots/builder.webp)

## Why OviLink

- **Yours.** Free and MIT-licensed, with no artificial limits in the self-hosted edition and no mandatory paid services. You can export everything.
- **Runs on cheap hosting.** Plain PHP 8.2+ with no Composer dependencies, so upload it to a £3/month cPanel account and open the installer. SQLite works out of the box, and PostgreSQL and MySQL/MariaDB are supported. Docker is optional.
- **Designed, not templated.** There are 14 themes with their own type pairings, button styles and personalities. Owners can then change colours, fonts, buttons, corners, alignment and backgrounds without writing code.
- **Private by default.** Public pages set no cookies, and no IP addresses or user agents are stored. Analytics are anonymous daily aggregates, and videos load only when the visitor presses play.
- **Built to extend.** A documented block plugin system, a REST API with an OpenAPI spec, signed webhooks, and extension points for OviSocial, OviBot and Ovi Analytics.

## Features

| | |
|---|---|
| **Profiles** | Multiple profiles per account, unlimited blocks, custom URLs, custom domains with DNS ownership verification, profile photo, bio, SEO title/description, social image, `noindex`, import/export (JSON with embedded images) |
| **Builder** | Drag-and-drop ordering, live phone and desktop preview, inspector panels, media library, autosave, keyboard reordering, light and dark mode, mobile editing |
| **Blocks** | Link, featured content, social icons (43 platforms), heading, text, image, gallery (grid or carousel), video & audio (YouTube, Vimeo, Spotify), product, contact card with vCard, email signup, divider/spacer, plus community plugins (a countdown example is included) |
| **Scheduling** | Show any block from a date and/or hide it after one; mark links as featured |
| **Design** | 14 themes; background colour, gradient or image; text, accent and button colours; 10 self-hosted fonts; 7 button styles; corners; alignment; photo shape; entrance animations |
| **Sharing** | QR codes (SVG/PNG, custom colours), Open Graph and Twitter cards, JSON-LD, sitemap, canonical URLs |
| **Analytics** | Views, unique visitors, clicks, CTR, clicks per block, referrers, devices, browsers, optional countries, 7/30/90/365-day ranges, CSV export |
| **Verification** | Automatic badge for verified custom domains; otherwise rule-based eligibility and admin review. Renaming a manually verified page removes the badge |
| **Admin** | Users (roles, suspension, plans), profiles (publish, verify, delete), abuse reports, verification queue, platform settings, audit log, system health, one-click backup |
| **Platform** | Single-user or multi-user mode, account entitlements ready for managed hosting (off by default), REST API and tokens, webhooks, CLI, backup and restore across databases |

## Screenshots

These are screenshots of the real application running the bundled demonstration profiles. The analytics figures are synthetic sample data created with `php bin/ovilink demo --sample-stats`.

![All 14 themes applied to the same profile](docs/screenshots/themes.webp)

| Design panel | Dark mode |
|---|---|
| ![Theme picker and customisation](docs/screenshots/builder-design.webp) | ![Builder in dark mode](docs/screenshots/builder-dark.webp) |
| **Analytics** | **Administration** |
| ![Analytics dashboard](docs/screenshots/analytics.webp) | ![Admin overview with system health](docs/screenshots/admin.webp) |

| Maya Quinn · Ovi Night | North Street Coffee · Terracotta | The Velvet Hours · Arcade | Dr Ada Okafor · Paper |
|---|---|---|---|
| ![](docs/screenshots/profile-maya-quinn.webp) | ![](docs/screenshots/profile-north-street-coffee.webp) | ![](docs/screenshots/profile-the-velvet-hours.webp) | ![](docs/screenshots/profile-dr-ada-okafor.webp) |

## Try OviLink

[Explore the interactive demo or see a live page](https://links.ovistack.co/). Switching from another link page? In the builder, choose **More actions → Paste links**, preview your URLs, and add them in one go.

## Quick start

**Shared hosting (cPanel, Plesk, DirectAdmin):** upload the release zip, point your domain's document root at `public/`, then open the site. The installer takes one screen. See the [installation guide](docs/installation.md).

**Command line:**

```bash
git clone https://github.com/baillie-ovi/ovilink.git && cd ovilink
php bin/ovilink install            # asks a few questions, sets up SQLite
php bin/ovilink serve              # http://127.0.0.1:8080
```

**Docker (optional):**

```bash
docker compose up -d               # then open http://localhost:8080
```

Requirements: PHP 8.2+ with `pdo_sqlite` (or `pdo_pgsql` / `pdo_mysql`), `gd`, `mbstring`, `fileinfo`, and `zip` for backups.

## Documentation

- [Installation](docs/installation.md): web installer, CLI and requirements
- [Deployment](docs/deployment.md): cPanel, VPS (nginx/Apache/Caddy), Docker, custom domains and HTTPS, cron, upgrades
- [Configuration](docs/configuration.md): every `.env` option
- [Architecture](docs/architecture.md): how the code is organised and why
- [Blocks & plugins](docs/blocks.md): writing a community block
- [API](docs/api.md): authentication, endpoints and webhooks (live docs at `/docs/api`)
- [Integrations](docs/integrations.md): OviSocial, OviBot and Ovi Analytics extension points
- [Security](docs/security.md): the security model
- [Known limitations](docs/limitations.md)

## Testing

```bash
php tests/run.php                                        # SQLite
TEST_DB_DRIVER=pgsql TEST_DB_USER=… TEST_DB_PASSWORD=… php tests/run.php
TEST_DB_DRIVER=mysql TEST_DB_USER=… TEST_DB_PASSWORD=… php tests/run.php
python tests/e2e/journey.py                              # browser journey from a clean install
```

The suite has 38 tests and over 500 assertions. It covers auth, CSRF, rate limits, tenant isolation, XSS, uploads, SSRF, custom domains, verification, analytics, imports, backups and admin, and runs against all three databases in CI.

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md), and please report security issues privately as described in [SECURITY.md](SECURITY.md).

## Licence

[MIT](LICENSE). Bundled fonts, icons and scripts are listed in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
