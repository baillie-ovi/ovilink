# Configuration

Settings live in two places:

- **`.env`** (server configuration, written by the installer). Real environment
  variables override the file, so Docker/systemd/Passenger can inject them.
- **Admin → Settings** (platform behaviour, stored in the database).

## `.env` reference

| Key | Default | Description |
|---|---|---|
| `APP_URL` | — | Public base URL, including any sub-directory. Used for absolute links, canonical URLs and the dashboard host. |
| `APP_KEY` | — | 64 hex characters. Signs CSRF tokens, flash messages, analytics salts and rate-limit buckets. Changing it signs everyone out. |
| `APP_DEBUG` | `false` | Show error details. Never enable in production. |
| `INSTALLED` | — | `1` once installed; until then only `/install` is reachable. |
| `APP_ALIASES` | — | Extra hostnames that serve the dashboard (comma-separated). |
| `ALLOW_ANY_HOST` | `false` | Development only: treat every Host header as the app. |
| `DB_DRIVER` | `sqlite` | `sqlite`, `pgsql` or `mysql` (MariaDB too). |
| `DB_DATABASE` | `storage/database/ovilink.sqlite` | SQLite file path or database name. |
| `DB_HOST` / `DB_PORT` / `DB_USERNAME` / `DB_PASSWORD` / `DB_SSLMODE` | — | Server databases. |
| `TRUST_PROXY` | `false` | Trust `X-Forwarded-*`, `CF-Connecting-IP`, `X-Real-IP`. |
| `FORCE_HTTPS` | `false` | Treat requests as HTTPS when `APP_URL` is https (for proxies that don't send headers). |
| `UPLOADS_DIR` | `storage/uploads` | Where images are stored. |
| `MAIL_DRIVER` | `log` | `log`, `mail` or `smtp`. |
| `MAIL_FROM`, `MAIL_FROM_NAME` | — | Sender. |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION` (`tls`/`ssl`), `SMTP_USERNAME`, `SMTP_PASSWORD` | — | SMTP delivery. |
| `INSTALL_TOKEN` | — | Require this secret on the web installer. |
| `OUTBOUND_ALLOWED_PORTS` | `80,443` | Ports webhooks may use. |
| `OUTBOUND_ALLOW_PRIVATE` | `false` | Allow webhooks to private IPs (only for trusted single-user installs). |
| `DISABLE_PSEUDO_CRON` | `false` | Set `true` when you run `bin/ovilink cron` from cron. |
| `PLUGINS_DISABLED` | `false` | Skip loading `plugins/blocks/*`. |
| `OVI_ANALYTICS_*`, `OVISOCIAL_*`, `OVIBOT_*` | — | Optional integrations, see [integrations.md](integrations.md). |

## Email

Email is used for password resets and (if enabled) email confirmation. With
`MAIL_DRIVER=log` messages are written to `storage/logs/mail.log`, which is fine
for a single-user site. Use `php bin/ovilink reset-password` instead.

## Admin settings

| Setting | Notes |
|---|---|
| Site name, home headline | Shown on the landing page and emails. |
| Registration open/closed | Closed: add users with `php bin/ovilink create-user`. |
| Single-user mode | `/` shows the first admin's first published profile. |
| Default theme | For new profiles. |
| Extra reserved URLs | Slugs nobody may claim. |
| Analytics retention | Days of daily aggregates to keep (0 = forever). |
| Trusted country header | e.g. `CF-IPCountry`. Leave empty to skip country stats. |
| Verification thresholds | Minimum account age and active links before requesting manual verification. |
| Enforce plan limits | Off by default. See below. |

## Entitlements (managed hosting)

Self-hosted installs are unlimited. To run OviLink as a service, copy
`config/plans.example.php` to `config/plans.php`, adjust the plans
(`profiles`, `blocks_per_profile`, `custom_domains`, `storage_mb`,
`remove_branding`, `api`, `webhooks`), turn on **Enforce plan limits**, and assign
plans to users in **Admin → Users**. OviLink includes no billing provider. Wire
your own to update `users.plan`.
