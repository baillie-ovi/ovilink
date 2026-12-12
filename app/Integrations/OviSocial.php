<?php
declare(strict_types=1);

namespace OviLink\Integrations;

use OviLink\Core\Env;
use OviLink\Core\SafeHttp;
use OviLink\Services\Hooks;

/**
 * OviSocial bridge (extension point).
 *
 * When configured, profile changes are announced to OviSocial so it can keep
 * a creator's bio link in sync across scheduled posts. Payloads are signed
 * with OVISOCIAL_SECRET. OviLink does not depend on OviSocial being online.
 */
final class OviSocial implements Integration
{
    public function id(): string { return 'ovisocial'; }
    public function name(): string { return 'OviSocial'; }
    public function description(): string { return 'Notify OviSocial when a profile is created, renamed or deleted.'; }

    public function configured(): bool
    {
        return (bool) Env::get('OVISOCIAL_WEBHOOK_URL') && (bool) Env::get('OVISOCIAL_SECRET');
    }

    public function register(Hooks $hooks): void
    {
        foreach (['profile.created', 'profile.updated', 'profile.deleted'] as $event) {
            $hooks->on($event, function (string $event, array $payload) {
                $body = json_out(['event' => $event, 'data' => $payload]);
                SafeHttp::post((string) Env::get('OVISOCIAL_WEBHOOK_URL'), $body, [
                    'Content-Type' => 'application/json',
                    'X-Ovi-Signature' => 'sha256=' . hash_hmac('sha256', $body, (string) Env::get('OVISOCIAL_SECRET')),
                ], 3);
            });
        }
    }
}
