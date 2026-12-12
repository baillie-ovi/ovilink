# Installation

OviLink needs **PHP 8.2 or newer** with these extensions: `pdo` plus one of
`pdo_sqlite` / `pdo_pgsql` / `pdo_mysql`, `gd` (image uploads), `mbstring`,
`fileinfo`, `json`, and optionally `zip` (one-click backups), `intl`
(international domain names) and `curl` (webhooks). Most shared hosts have all of these.

There is **nothing to compile and no Composer step**.

## Option A — Web installer (shared hosting)

1. Download the latest release zip and upload/extract it, e.g. to `~/ovilink`.
2. Point your domain or subdomain's **document root** at `ovilink/public`.
   In cPanel: *Domains → (your domain) → Manage → Document Root*.
   *Can't change the document root?* Upload the whole folder into the web root;
   the included root `.htaccess` routes everything into `public/` and blocks the private folders.
3. Make sure `storage/` is writable by PHP (usually it already is).
4. Visit your site. You'll be taken to `/install`:
   - choose **Many people** (open sign-ups) or **Just me** (sign-ups closed). Either way the home page `/` is the OviLink home page and profiles live at `/your-name`,
   - pick **SQLite** unless you already have a PostgreSQL/MySQL database,
   - create your administrator account,
   - optionally add the four demonstration profiles.
5. You're in. Bookmark `/dashboard`.

The installer writes `.env` in the project root (outside `public/`). If it can't,
it shows the exact content to paste into that file yourself.

> **Public server?** Set `INSTALL_TOKEN` in your hosting environment before
> uploading; the installer will then require it, so nobody else can install first.

## Option B — Command line

```bash
php bin/ovilink install
# or non-interactively:
php bin/ovilink install --no-interaction --url=https://links.example.com \
  --db=sqlite --admin-name="Your Name" --admin-email=you@example.com \
  --admin-password='a long passphrase' --mode=single
```

For PostgreSQL or MySQL/MariaDB add `--db=pgsql` (or `mysql`) and
`--db-host --db-port --db-name --db-user --db-password`. Create the empty
database first, using `utf8mb4` on MySQL.

Then run it locally with `php bin/ovilink serve`, or deploy behind a web server
(see [deployment.md](deployment.md)).

## Option C — Docker

```bash
docker compose up -d       # SQLite, data in the ./docker-data volume
```

Open http://localhost:8080 and complete the installer. See `docker/` for a
PostgreSQL compose file.

## After installing

- Add the cron job (optional but recommended), see [deployment.md](deployment.md#cron).
- Configure email so password resets reach users, see [configuration.md](configuration.md#email).
- Set `APP_URL` to `https://…` once your certificate works.
- Download a backup from **Admin → Download backup**, or run `php bin/ovilink backup`.

## Useful CLI commands

| Command | Purpose |
|---|---|
| `php bin/ovilink migrate` | Apply new database migrations after an upgrade |
| `php bin/ovilink create-admin` | Add another administrator |
| `php bin/ovilink reset-password` | Reset a password without email |
| `php bin/ovilink demo [--sample-stats]` | Add demonstration profiles |
| `php bin/ovilink backup [file]` / `restore <file>` | Back up / restore database + uploads |
| `php bin/ovilink cron` | Housekeeping and domain re-checks |
| `php bin/ovilink health` | Show versions, migration status and plugin errors |
