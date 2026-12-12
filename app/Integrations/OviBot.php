<?php
declare(strict_types=1);

namespace OviLink\Integrations;

use OviLink\Core\Env;
use OviLink\Core\SafeHttp;
use OviLink\Services\Hooks;

/**
 * OviBot bridge (extension point).
 *
 * Forwards new email sign-ups and abuse reports to an OviBot endpoint so an
 * assistant can follow up or triage. A future "chat" block can be shipped as
 * a community block (see plugins/blocks) without changing core.
 */
final class OviBot implements Integration
{
    public function id(): string { return 'ovibot'; }
    public function name(): string { return 'OviBot'; }
    public function description(): string { return 'Pass new subscribers and abuse reports to OviBot for follow-up.'; }

    public function configured(): bool
    {
        return (bool) Env::get('OVIBOT_WEBHOOK_URL') && (bool) Env::get('OVIBOT_SECRET');
    }

    public function register(Hooks $hooks): void
    {
        foreach (['subscriber.created', 'report.created'] as $event) {
            $hooks->on($event, function (string $event, array $payload) {
                $body = json_out(['event' => $event, 'data' => $payload]);
                SafeHttp::post((string) Env::get('OVIBOT_WEBHOOK_URL'), $body, [
                    'Content-Type' => 'application/json',
                    'X-Ovi-Signature' => 'sha256=' . hash_hmac('sha256', $body, (string) Env::get('OVIBOT_SECRET')),
                ], 3);
            });
        }
    }
}
