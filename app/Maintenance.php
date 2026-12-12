<?php
declare(strict_types=1);

namespace OviLink;

/** Housekeeping: run from cron (`php bin/ovilink cron`) or the pseudo-cron. */
final class Maintenance
{
    public function __construct(private App $app)
    {
    }

    public function run(bool $withDns = true): array
    {
        $db = $this->app->db();
        $out = [];
        $this->app->limiter()->prune();
        $this->app->analytics()->prune();
        $out['sessions_removed'] = $db->delete('sessions', 'expires_at < ?', [now()]);
        $out['tokens_removed'] = $db->delete('password_resets', 'expires_at < ?', [now()]);
        if ($withDns) {
            $out['domains'] = $this->app->domains()->recheckAll();
        }
        return $out;
    }
}
