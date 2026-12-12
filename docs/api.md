# REST API

Interactive reference: **`/docs/api`** on your install. Machine-readable spec:
**`/api/v1/openapi.json`** (OpenAPI 3.1, which Postman and Insomnia can import).

## Authentication

Create a token in **Account → API tokens** and send it as a bearer token:

```bash
curl -H "Authorization: Bearer ovl_…" https://links.example.com/api/v1/profiles
```

Tokens are stored hashed, shown once, act as your account, and stop working
immediately if revoked or if the account is suspended. They can't change
passwords, email, tokens, webhooks or delete the account.

## Examples

```bash
# Create a profile
curl -X POST $BASE/api/v1/profiles -H "Authorization: Bearer $T" -H 'Content-Type: application/json' \
  -d '{"title":"Launch page","slug":"launch","theme":"signal"}'

# Add a featured link that appears on 1 March
curl -X POST $BASE/api/v1/profiles/7/blocks -H "Authorization: Bearer $T" -H 'Content-Type: application/json' \
  -d '{"type":"link","is_featured":true,"starts_at":"2027-03-01T09:00:00Z","data":{"title":"Pre-order","url":"https://shop.example"}}'

# Upload an image, then use the returned filename
curl -X POST $BASE/api/v1/uploads -H "Authorization: Bearer $T" -F file=@photo.jpg

# Last 30 days of analytics
curl "$BASE/api/v1/profiles/7/analytics?days=30" -H "Authorization: Bearer $T"
```

## Conventions

- JSON in, JSON out. Successful responses wrap data in `{"data": …}`.
- Errors: `{"error":{"status":422,"message":"…","fields":{"url":"…"}}}`.
- `PATCH` is partial. Unknown fields are ignored.
- Rate limits return `429`. Writes are limited to 240 per minute per user.
- Block `data` follows the field schema from `GET /block-types`.

## Webhooks

Add endpoints in **Account → Webhooks** and choose events:
`profile.created`, `profile.updated`, `profile.deleted`, `subscriber.created`,
`report.created`, `verification.changed`.

Each delivery is a `POST` with JSON `{"event","sent_at","data"}` and the headers
`X-OviLink-Event`, `X-OviLink-Timestamp` and
`X-OviLink-Signature: sha256=HMAC_SHA256(secret, timestamp + "." + body)`.
Verify the signature and reject old timestamps. Deliveries run after the page
response is produced (and after it has been sent, on PHP-FPM), time out after 4 seconds, follow no redirects, and can't target
private or internal addresses.
