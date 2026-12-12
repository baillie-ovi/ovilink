# Ovi integrations

OviLink is **fully functional on its own**. The integrations below are optional
extension points for other Ovi products. They are switched on only by server
configuration, and they fail quietly without affecting visitors.

> **Status:** these bridges define the contract on the OviLink side and are
> covered by OviLink's own tests. They have **not** been tested against live
> OviSocial, OviBot or Ovi Analytics deployments. The receiving endpoints must
> implement the payloads below.

| Integration | Enable with | What OviLink sends |
|---|---|---|
| **Ovi Analytics** | `OVI_ANALYTICS_ENDPOINT`, `OVI_ANALYTICS_KEY` | `php bin/ovilink integrations:sync [--day=YYYY-MM-DD]` POSTs anonymised daily totals per profile: `{"source":"ovilink","version","rows":[{"profile_id","slug","day","views","visitors","clicks"}]}` with `Authorization: Bearer <key>`. Schedule it daily. |
| **OviSocial** | `OVISOCIAL_WEBHOOK_URL`, `OVISOCIAL_SECRET` | `profile.created/updated/deleted` events as `{"event","data":{"profile":{…}}}`, signed `X-Ovi-Signature: sha256=HMAC(secret, body)`, so scheduled posts can keep bio links current. |
| **OviBot** | `OVIBOT_WEBHOOK_URL`, `OVIBOT_SECRET` | `subscriber.created` and `report.created` events (same envelope and signature) for follow-up and moderation triage. |

All outbound calls go through `SafeHttp` (SSRF-protected, no redirects, short timeouts).

## Writing your own integration

Implement `OviLink\Integrations\Integration`:

```php
final class MyCrm implements Integration {
    public function id(): string { return 'mycrm'; }
    public function name(): string { return 'My CRM'; }
    public function description(): string { return 'Push new subscribers to My CRM.'; }
    public function configured(): bool { return (bool) Env::get('MYCRM_URL'); }
    public function register(Hooks $hooks): void {
        $hooks->on('subscriber.created', fn ($event, $payload, $userId) => SafeHttp::post(Env::get('MYCRM_URL'), json_out($payload)));
    }
}
```

Register it in `App::integrations()`. For per-user integrations, prefer the
user-level webhooks, which need no code.

A chat widget for OviBot, or an OviSocial feed, would be shipped as a **block
plugin** (see [blocks.md](blocks.md)) so that it stays optional.
