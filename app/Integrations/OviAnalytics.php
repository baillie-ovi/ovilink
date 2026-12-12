<?php
declare(strict_types=1);

namespace OviLink\Integrations;

use OviLink\Core\Env;
use OviLink\Core\SafeHttp;
use OviLink\Services\Hooks;

/**
 * Ovi Analytics bridge (extension point).
 *
 * When OVI_ANALYTICS_ENDPOINT and OVI_ANALYTICS_KEY are set, OviLink forwards
 * already-anonymised daily aggregates (never raw visitor data) via
 * `php bin/ovilink integrations:sync`. Native analytics keep working either way.
 */
final class OviAnalytics implements Integration
{
    public function id(): string { return 'ovi-analytics'; }
    public function name(): string { return 'Ovi Analytics'; }
    public function description(): string { return 'Send anonymised daily profile totals to an Ovi Analytics workspace.'; }

    public function configured(): bool
    {
        return (bool) Env::get('OVI_ANALYTICS_ENDPOINT') && (bool) Env::get('OVI_ANALYTICS_KEY');
    }

    public function register(Hooks $hooks): void
    {
        // Aggregates are pushed by the CLI sync command; no per-request work.
    }

    /** @param array<int, array{profile_id:int, slug:string, day:string, views:int, visitors:int, clicks:int}> $rows */
    public function push(array $rows): array
    {
        $body = json_out(['source' => 'ovilink', 'version' => OVILINK_VERSION, 'rows' => $rows]);
        return SafeHttp::post((string) Env::get('OVI_ANALYTICS_ENDPOINT'), $body, [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . Env::get('OVI_ANALYTICS_KEY'),
        ], 10);
    }
}
