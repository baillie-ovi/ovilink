<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\SafeHttp;

/**
 * Event bus for integrations and outbound webhooks.
 *
 * Events: profile.created, profile.updated, profile.deleted,
 *         subscriber.created, report.created, verification.changed
 *
 * In-process listeners (integrations, plugins) run immediately. Webhook
 * deliveries are deferred until after the response is sent, signed with
 * HMAC-SHA256 and sent through SafeHttp (SSRF-protected).
 */
final class Hooks
{
    public const EVENTS = ['profile.created', 'profile.updated', 'profile.deleted', 'subscriber.created', 'report.created', 'verification.changed'];

    private array $listeners = [];
    private array $queue = [];
    private bool $flushRegistered = false;
    public bool $deferDelivery = true;

    public function __construct(private Database $db)
    {
    }

    public function on(string $event, callable $fn): void
    {
        $this->listeners[$event][] = $fn;
    }

    public function dispatch(string $event, array $payload, ?int $userId = null): void
    {
        foreach (array_merge($this->listeners[$event] ?? [], $this->listeners['*'] ?? []) as $fn) {
            try {
                $fn($event, $payload, $userId);
            } catch (\Throwable $e) {
                error_log("OviLink hook listener for $event failed: " . $e->getMessage());
            }
        }
        if ($userId === null) {
            return;
        }
        try {
            $hooks = $this->db->all('SELECT * FROM webhooks WHERE user_id = ? AND is_active = 1', [$userId]);
        } catch (\PDOException) {
            return;
        }
        foreach ($hooks as $h) {
            $events = array_map('trim', explode(',', (string) $h['events']));
            if (in_array($event, $events, true) || in_array('*', $events, true)) {
                $this->queue[] = [$h, $event, $payload];
            }
        }
        if ($this->queue && !$this->deferDelivery) {
            $this->flush();
        } elseif ($this->queue && !$this->flushRegistered) {
            $this->flushRegistered = true;
            register_shutdown_function(function () {
                if (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                $this->flush();
            });
        }
    }

    public function flush(): void
    {
        $queue = $this->queue;
        $this->queue = [];
        foreach ($queue as [$hook, $event, $payload]) {
            $this->deliver($hook, $event, $payload);
        }
    }

    public function deliver(array $hook, string $event, array $payload): array
    {
        $body = json_out(['event' => $event, 'sent_at' => gmdate('c'), 'data' => $payload]);
        $ts = (string) time();
        $sig = hash_hmac('sha256', $ts . '.' . $body, (string) $hook['secret']);
        $res = SafeHttp::post((string) $hook['url'], $body, [
            'Content-Type' => 'application/json',
            'X-OviLink-Event' => $event,
            'X-OviLink-Timestamp' => $ts,
            'X-OviLink-Signature' => 'sha256=' . $sig,
        ], 4);
        try {
            $this->db->update('webhooks', ['last_status' => $res['status']], 'id = ?', [$hook['id']]);
        } catch (\Throwable) {
        }
        return $res;
    }
}
