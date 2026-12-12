# Architecture

## Goals that shaped the design

- Run on the cheapest PHP hosting: no Composer, no Node build, no daemon, no Redis.
- One codebase for self-hosting today and a managed edition tomorrow.
- Small enough that a contributor can read the core in an afternoon.

## Layout

```
public/            Web root: index.php front controller, assets (CSS, JS, fonts, vendor)
app/
  bootstrap.php    Autoloader, .env, error handling
  App.php          Kernel: services, host routing, CSRF, auth gates, rate limits, headers
  Routes.php       Route table (app host, custom domains, installer)
  Core/            Framework: Request/Response, Router, Database, Schema, Migrator,
                   Auth (DB sessions), Csrf, RateLimiter, Validator, View, UrlGuard,
                   SafeHttp (SSRF-safe client), Mailer, Env
  Controllers/     Public, Auth, Dashboard, Account, Api, Admin, Install
  Services/        Profiles (tenant boundary), Themes, Analytics, Domains, Verification,
                   Uploads, Transfer (import/export), Backup, Hooks, Entitlements,
                   Settings, Audit, ProfileRenderer
  Blocks/          BlockType base class, registry, render/validation contexts, built-in types
  Integrations/    Optional Ovi product bridges
views/             Plain PHP templates (every value escaped with e())
database/migrations/  Portable schema migrations
plugins/blocks/    Community block plugins (countdown example)
bin/ovilink        CLI
tests/             Dependency-free unit + integration tests, Playwright journey
```

## Request lifecycle

1. `public/index.php` builds a `Request` and calls `App::handle()`.
2. If `INSTALLED` isn't set, only installer routes exist.
3. **Host routing.** The `Host` header is normalised. If it isn't the app host (or an
   alias), it must exactly match a *verified* row in `domains`, otherwise 404.
   Custom-domain requests get a reduced route table: the profile at `/`, media,
   vCards, signup, click tracking and plugin assets only. The dashboard is never
   reachable on a custom domain.
4. Route options apply CSRF (cookie-authenticated unsafe methods), auth
   (`user`/`admin`), `session_only` (refuse API tokens for account security actions)
   and DB-backed rate limits.
5. The controller returns a `Response`. `finalise()` adds security headers, CSP
   with a per-request nonce, cookies and flash messages.

## Data model

Timestamps are unix integers and days are `YYYY-MM-DD` strings, so the same SQL
runs on SQLite, PostgreSQL and MySQL. Block content is a JSON column validated
by its block type; nothing in it is trusted at render time either.

```
users ─┬─ profiles ─┬─ blocks
       │            ├─ domains (verified hostnames → profile)
       │            ├─ stats_daily / stats_dims (aggregates only)
       │            ├─ subscribers, abuse_reports, verification_requests
       ├─ uploads (owned images)    ├─ api_tokens (sha256)    ├─ sessions (sha256)
       └─ webhooks                  settings · rate_limits · visitor_hashes · audit_log
```

## Tenant isolation

All user-scoped reads go through `Profiles::owned()`, `Profiles::ownedBlock()`,
`Domains::owned()` or explicit `user_id = ?` predicates. Image fields are checked
against the `uploads` table for the current user (`BlockContext::ownsUpload`), so
one tenant can't reference another tenant's files. The integration tests probe
every API route across accounts.

## Front end

- **Public pages** are server-rendered HTML with one small script (click beacon,
  click-to-load embeds, AJAX signup). They work without JavaScript.
- **The builder** is a vanilla-JS app (`builder.js`) that talks to the same
  REST API third parties use, with the session cookie and an `X-CSRF-Token` header.
  The preview is an iframe of `/preview/{id}` that reloads after each save and
  keeps its scroll position.
- Themes are CSS custom properties plus a per-theme signature class (`.t-<key>`),
  so a theme can change shape and behaviour as well as colour.

## Extensibility

- **Blocks**: `plugins/blocks/<name>/block.php` returning a `BlockType`. Fields
  are declarative, so the builder generates the editor and the server validates
  with the same schema. See [blocks.md](blocks.md).
- **Events**: `Hooks` dispatches `profile.*`, `subscriber.created`,
  `report.created` and `verification.changed` to in-process listeners and signed webhooks.
- **Integrations**: classes implementing `Integrations\Integration`.
- **Entitlements**: `Services\Entitlements` reads plan limits; core code asks
  `within()` / `allows()` and never hard-codes a plan.

## Why not a framework?

Laravel or Symfony would add a Composer install, roughly 40 MB of dependencies and a
PHP-extension checklist to every shared-hosting deployment. The pieces OviLink
needs (routing, PDO, templating, CSRF, migrations) are about 1,500 lines that
are easy to audit. The trade-off is that contributors need to learn a small
in-house core instead of a familiar framework.
