<?php
// Copy to config/plans.php to customise plans for a managed-hosting setup.
// Limits are only enforced when "Enforce plan limits" is on in Admin → Settings.
// null = unlimited. Keep a 'selfhosted' plan.
return [
    'selfhosted' => ['label' => 'Self-hosted (unlimited)', 'profiles' => null, 'blocks_per_profile' => null, 'custom_domains' => null, 'storage_mb' => null, 'analytics_days' => null, 'remove_branding' => true, 'api' => true, 'webhooks' => true],
    'free' => ['label' => 'Free', 'profiles' => 1, 'blocks_per_profile' => 50, 'custom_domains' => 0, 'storage_mb' => 50, 'analytics_days' => 30, 'remove_branding' => false, 'api' => true, 'webhooks' => false],
    'pro' => ['label' => 'Pro', 'profiles' => 5, 'blocks_per_profile' => null, 'custom_domains' => 3, 'storage_mb' => 1024, 'analytics_days' => 730, 'remove_branding' => true, 'api' => true, 'webhooks' => true],
];
