# Security model

| Area | Measure |
|---|---|
| Passwords | `password_hash` with Argon2id (bcrypt fallback), rehash on login, 10-character minimum, constant-work login for unknown emails |
| Sessions | Random 256-bit token in an `HttpOnly`, `Secure`, `SameSite=Lax` cookie; only its SHA-256 is stored; 30-day sliding expiry; password change revokes other sessions; suspension revokes sessions and tokens |
| CSRF | HMAC tokens tied to the session (or a guest cookie) on every cookie-authenticated unsafe request, plus an Origin/Referer same-host check. Public forms use signed, time-bucketed, cookie-free tokens |
| XSS | All template output escaped; block data validated on write and escaped on render; strict CSP with per-request nonces, no inline scripts, `object-src 'none'`, `base-uri 'none'`; JSON embedded with `JSON_HEX_*` |
| Clickjacking | `frame-ancestors 'none'` / `X-Frame-Options: DENY`, except the builder preview (`SAMEORIGIN`) |
| Tenant isolation | Ownership enforced in the service layer for profiles, blocks, domains, uploads, subscribers and tokens; other tenants' resources return 404 |
| Input validation | Declarative validator and per-block field schemas; slugs, colours, hostnames and URLs are whitelisted |
| URLs | Links accept only `http`, `https`, `mailto`, `tel` and `sms`; credentials in URLs are refused; outbound links use `rel="noopener ugc"` |
| Uploads | Max 8 MB; type sniffed from bytes; JPEG/PNG/WebP/GIF only (no SVG); decoded and **re-encoded with GD** (strips EXIF/GPS and polyglot payloads); random names; stored outside the web root; served with `nosniff` and a sandbox CSP |
| SSRF | Webhooks and integrations use `SafeHttp`: http(s) only, ports 80/443, DNS resolved once and every address checked against private, reserved, link-local, CGNAT and IPv4-mapped ranges, connection pinned to the checked IP (defeats DNS rebinding), no redirects, size and time limits |
| Custom domains | Host header normalised; only DNS-TXT-verified hostnames are routed; unverified claims expire after 72 h; the app's own hostname can't be claimed; the dashboard is unreachable on custom domains; `/internal/tls-check` stops certificate issuance for junk hosts |
| Rate limiting | DB-backed fixed windows on login (per IP and per account), registration, password reset, signup forms, reports, uploads, API writes and click tracking |
| Enumeration | Password reset and signup forms respond identically whether or not an address exists |
| Open redirects | `?next=` only accepts same-site relative paths |
| CSV export | Cells starting with `= + - @` are prefixed to prevent formula injection |
| Secrets | `.env` lives outside `public/`, written `0600`; the root `.htaccess` denies private folders for shared-hosting fallback installs |
| Analytics privacy | No cookies; IPs and user agents are never stored; daily-rotating salted hash for unique visitors, deleted daily; DNT/GPC respected |
| Admin | Role-gated routes; admins can't demote or suspend themselves; actions written to an audit log |

The integration suite (`tests/integration`) includes regression tests for each of
these areas. Report vulnerabilities as described in [SECURITY.md](../SECURITY.md).
