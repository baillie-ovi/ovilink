# Contributing to OviLink

Thanks for helping! OviLink aims to stay **simple to run on cheap hosting**, so
please read the principles before proposing large changes.

## Principles

1. **No required dependencies.** Core is plain PHP 8.2+ with no Composer
   packages. Front-end libraries are vendored, MIT/CC0/OFL only, and small.
2. **Portable SQL.** Every query must run on SQLite, PostgreSQL and MySQL/MariaDB.
   Timestamps are unix integers; days are `YYYY-MM-DD` strings.
3. **Escape everything.** Templates use `e()` for all output. Never echo user data raw.
4. **Tenant-scoped data access.** Fetch user-owned rows through
   `Profiles::owned()` / `ownedBlock()` or an explicit `user_id = ?` clause.
5. **Privacy first.** Don't add cookies to public pages or store personal data in analytics.
6. **Accessible UI.** Real buttons and labels, visible focus, keyboard paths, AA contrast.

## Getting started

```bash
php bin/ovilink install --url=http://127.0.0.1:8080 --demo
php bin/ovilink serve
php tests/run.php
```

## Pull requests

- Keep PRs focused, and describe the user-facing change and how you tested it.
- Add or update tests in `tests/` (unit or integration). CI runs them on SQLite,
  PostgreSQL and MariaDB across PHP 8.2–8.4.
- Database changes need a new file in `database/migrations/`. Never edit a released migration.
- Run `php -l` on changed files and keep to the existing code style (PSR-12-ish,
  `declare(strict_types=1)`, typed signatures).
- New UI should work at 360px wide and in dark mode.

## Adding a block

Most feature requests are best done as a block plugin. See [docs/blocks.md](docs/blocks.md).
Built-in blocks are accepted when they're broadly useful and need no third-party service.

## Adding a theme

Themes live in `app/Services/Themes.php` with signature CSS in
`public/assets/css/public.css` (`.t-<key>`). A new theme should be visibly
distinct from the existing 14, not a recolour. Include a screenshot in your PR.

## Reporting bugs

Use the issue templates. Include the version (`VERSION`), PHP version, database and
steps to reproduce. **Security issues go to [SECURITY.md](SECURITY.md), not issues.**
