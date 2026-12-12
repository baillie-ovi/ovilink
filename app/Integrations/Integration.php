<?php
declare(strict_types=1);

namespace OviLink\Integrations;

use OviLink\Services\Hooks;

/**
 * Extension point for first-party Ovi products and third-party services.
 * Integrations are optional: OviLink works fully without any of them.
 * Enable them in .env (see docs/integrations.md).
 */
interface Integration
{
    public function id(): string;

    public function name(): string;

    public function description(): string;

    /** True when the required configuration is present. */
    public function configured(): bool;

    /** Subscribe to OviLink events. Called once per request when configured. */
    public function register(Hooks $hooks): void;
}
