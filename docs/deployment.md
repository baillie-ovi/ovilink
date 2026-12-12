# Deployment

OviLink is a standard PHP application whose web root is `public/`.
Everything else (`app/`, `storage/`, `.env`) must stay outside the web root.

## cPanel / shared hosting (Apache or LiteSpeed)

Follow [installation.md](installation.md#option-a--web-installer-shared-hosting).
`public/.htaccess` handles routing. Then:

- **HTTPS**: enable AutoSSL for the domain, then set `APP_URL=https://…` in `.env`
  and uncomment the HTTPS redirect in `public/.htaccess`.
- **PHP version**: choose PHP 8.2+ in *MultiPHP Manager* / *Select PHP Version*,
  with the `gd`, `pdo_sqlite`, `mbstring`, `fileinfo` and `zip` extensions ticked.
- **Email**: set `MAIL_DRIVER=mail` (uses the host's mailer) or `smtp`.

## VPS with nginx + PHP-FPM

See `examples/nginx.conf`. The essentials:

```nginx
root /var/www/ovilink/public;
location / { try_files $uri /index.php$is_args$args; }
location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/index.php; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
client_max_body_size 12m;
```

Apache: `examples/apache-vhost.conf`. Caddy: `examples/Caddyfile`.

## Behind Cloudflare or another proxy

Set `TRUST_PROXY=true` so client IPs (for rate limiting) and HTTPS are
detected correctly. **Only** do this when the server is reachable solely
through the proxy. To get country analytics from Cloudflare, enter
`CF-IPCountry` under *Admin → Settings → Trusted country header*.

## Custom domains and HTTPS

When a user connects `links.theirsite.com`:

1. They add the TXT record `_ovilink.links.theirsite.com = ovilink-verification=…`
   and point the hostname at your server (CNAME to your `APP_URL` host, or an A record).
2. They press **Verify**. Only verified hostnames are ever served; anything else gets a 404.
3. The server needs a certificate for that hostname:
   - **Caddy (recommended for many domains)**: on-demand TLS with the built-in
     check endpoint, so certificates are issued only for verified domains. The
     `ask` URL must use your main OviLink hostname (see `examples/Caddyfile`):
     ```caddy
     { on_demand_tls { ask https://links.example.com/internal/tls-check } }
     https:// { tls { on_demand } root * /var/www/ovilink/public  php_fastcgi unix//run/php/php8.3-fpm.sock  file_server }
     ```
   - **cPanel**: add the domain as an alias/addon pointing at the same document
     root; AutoSSL issues the certificate.
   - **nginx + certbot**: add a server block per domain, or use a wildcard proxy.

`/internal/tls-check?domain=…` returns 200 only for verified domains.

## Cron

Housekeeping (pruning expired sessions, rate-limit rows and visitor hashes,
applying analytics retention, and re-checking domains every 6 hours) runs
occasionally on page views. For predictable behaviour add a cron job and set
`DISABLE_PSEUDO_CRON=true`:

```
*/15 * * * * php /path/to/ovilink/bin/ovilink cron > /dev/null 2>&1
```

## Backups

- Web: **Admin → Download backup** (zip of all data + uploads).
- CLI: `php bin/ovilink backup` writes and verifies `storage/backups/ovilink-<date>.zip`.
- Restore: `php bin/ovilink restore file.zip` (replaces data in the configured database).

Backups are database-agnostic, so the same file restores into SQLite, PostgreSQL
or MySQL. That is also how you migrate between them: back up, change `DB_*`
in `.env`, run `php bin/ovilink migrate`, then restore.

Also keep a copy of `.env`. `APP_KEY` signs sessions and form tokens.

## Upgrading

1. Take a backup.
2. Replace the application files (keep `.env`, `storage/` and `plugins/blocks/` custom plugins).
3. Run `php bin/ovilink migrate` (or open *Admin*, which shows pending migrations).
4. Check *Admin → Overview → System health*.
5. Fetch the actual CSS and JavaScript URLs from the homepage. Check that they return
   the expected content types, not a 403 or a PHP page. On shared hosting, public
   static assets usually need mode 0644 and their directories need to be traversable.
   Do not loosen permissions on configuration or storage.

## Docker

```bash
docker compose up -d                                  # SQLite
docker compose -f docker/compose.postgres.yml up -d   # PostgreSQL
```

The image is based on `php:8.3-apache` and persists `storage/` and `.env` in a
volume. Put it behind Caddy/Traefik/nginx for HTTPS.
