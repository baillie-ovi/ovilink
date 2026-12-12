<?php
declare(strict_types=1);

namespace OviLink\Services;

/**
 * Account entitlements, prepared for a future managed-hosting edition.
 *
 * Self-hosted installs default to the 'selfhosted' plan with no limits, and
 * limits are only enforced when the admin turns on `entitlements_enabled`.
 * Plans can be customised in config/plans.php (copy config/plans.example.php).
 * No payment provider is wired in, and none is required.
 */
final class Entitlements
{
    private array $plans;

    public function __construct(private Settings $settings)
    {
        $custom = OVILINK_ROOT . '/config/plans.php';
        $this->plans = is_file($custom) ? (array) require $custom : self::defaultPlans();
        $this->plans['selfhosted'] ??= self::defaultPlans()['selfhosted'];
    }

    public static function defaultPlans(): array
    {
        $unlimited = ['label' => 'Unlimited', 'profiles' => null, 'blocks_per_profile' => null, 'custom_domains' => null, 'storage_mb' => null, 'analytics_days' => null, 'remove_branding' => true, 'api' => true, 'webhooks' => true];
        return [
            'selfhosted' => ['label' => 'Self-hosted (unlimited)'] + $unlimited,
            'free' => ['label' => 'Free', 'profiles' => 1, 'blocks_per_profile' => 50, 'custom_domains' => 0, 'storage_mb' => 50, 'analytics_days' => 30, 'remove_branding' => false, 'api' => true, 'webhooks' => false],
            'pro' => ['label' => 'Pro', 'profiles' => 5, 'blocks_per_profile' => null, 'custom_domains' => 3, 'storage_mb' => 1024, 'analytics_days' => 730, 'remove_branding' => true, 'api' => true, 'webhooks' => true],
        ];
    }

    public function enabled(): bool
    {
        return $this->settings->bool('entitlements_enabled');
    }

    public function plans(): array
    {
        return $this->plans;
    }

    public function plan(array $user): array
    {
        if (!$this->enabled()) {
            return $this->plans['selfhosted'];
        }
        return $this->plans[$user['plan'] ?? 'selfhosted'] ?? $this->plans['selfhosted'];
    }

    /** Numeric limit or null for unlimited. */
    public function limit(array $user, string $key): ?int
    {
        $v = $this->plan($user)[$key] ?? null;
        return $v === null ? null : (int) $v;
    }

    public function allows(array $user, string $feature): bool
    {
        return (bool) ($this->plan($user)[$feature] ?? true);
    }

    /** True when $current is still below the plan limit. */
    public function within(array $user, string $key, int $current): bool
    {
        $l = $this->limit($user, $key);
        return $l === null || $current < $l;
    }
}
