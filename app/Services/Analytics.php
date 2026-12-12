<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\Request;

/**
 * Privacy-first analytics.
 *
 *  - No cookies, no fingerprinting stored, no IP addresses stored.
 *  - Unique visitors are counted with a daily-rotating salted hash of
 *    (IP, user agent, profile); hashes are deleted after the day ends, so
 *    visitors cannot be followed across days or profiles.
 *  - Only aggregates are kept: per day counts, referrer *domain*, device
 *    class, browser family and (optionally) country from a trusted proxy header.
 *  - Do Not Track / Global Privacy Control visitors are counted as a view but
 *    contribute no dimensions and no visitor hash.
 *  - Known bots and the profile owner's previews are ignored.
 */
final class Analytics
{
    private const BOT = '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|quora link|whatsapp|telegrambot|discordbot|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python-requests|httpclient|go-http|axios|node-fetch/i';

    public function __construct(private Database $db, private Settings $settings, private string $key)
    {
    }

    public static function isBot(string $ua): bool
    {
        return $ua === '' || (bool) preg_match(self::BOT, $ua);
    }

    public static function device(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua) => 'tablet',
            (bool) preg_match('/Mobi|iPhone|iPod|Android.*Mobile|Windows Phone/i', $ua) => 'mobile',
            default => 'desktop',
        };
    }

    public static function browser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };
    }

    /** Referrer reduced to a bare domain; same-site and empty become "Direct". */
    public static function referrer(?string $ref, string $ownHost, ?string $utmSource = null): string
    {
        if ($utmSource !== null && preg_match('/^[a-z0-9._-]{1,40}$/i', $utmSource)) {
            return strtolower($utmSource);
        }
        $host = strtolower((string) parse_url((string) $ref, PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm|mobile)\./', '', $host) ?? '';
        if ($host === '' || $host === $ownHost) {
            return 'Direct';
        }
        $map = ['t.co' => 'x.com', 'twitter.com' => 'x.com', 'instagram.com' => 'instagram.com', 'facebook.com' => 'facebook.com', 'youtube.com' => 'youtube.com', 'linkedin.com' => 'linkedin.com', 'lnkd.in' => 'linkedin.com', 'google.com' => 'google'];
        foreach ($map as $k => $v) {
            if ($host === $k || str_ends_with($host, '.' . $k)) {
                return $v;
            }
        }
        if (preg_match('/(^|\.)google\.[a-z.]+$/', $host)) {
            return 'google';
        }
        return mb_substr($host, 0, 100);
    }

    private function optedOut(Request $req): bool
    {
        return $req->header('dnt') === '1' || $req->header('sec-gpc') === '1';
    }

    public function recordView(array $profile, Request $req): void
    {
        $ua = $req->userAgent();
        if (self::isBot($ua) || $req->header('purpose') === 'prefetch' || $req->header('sec-purpose') !== null && str_contains((string) $req->header('sec-purpose'), 'prefetch')) {
            return;
        }
        $day = gmdate('Y-m-d', now());
        $pid = (int) $profile['id'];
        $this->db->increment('stats_daily', ['profile_id' => $pid, 'day' => $day, 'block_id' => 0, 'metric' => 'view']);
        if ($this->optedOut($req)) {
            return;
        }
        $salt = hash_hmac('sha256', 'visitor-salt|' . $day, $this->key);
        $hash = hash_hmac('sha256', $req->ip() . '|' . $ua . '|' . $pid, $salt);
        try {
            $this->db->insertRaw('visitor_hashes', ['day' => $day, 'hash' => $hash]);
            $this->db->increment('stats_daily', ['profile_id' => $pid, 'day' => $day, 'block_id' => 0, 'metric' => 'visitor']);
        } catch (\PDOException $e) {
            if (!Database::isUniqueViolation($e)) {
                throw $e;
            }
        }
        $dims = [
            'referrer' => self::referrer($req->header('referer'), $req->host(), isset($req->query['utm_source']) ? (string) $req->query['utm_source'] : null),
            'device' => self::device($ua),
            'browser' => self::browser($ua),
        ];
        $header = trim((string) $this->settings->get('country_header'));
        if ($header !== '') {
            $c = strtoupper((string) $req->header($header));
            $dims['country'] = preg_match('/^[A-Z]{2}$/', $c) && $c !== 'XX' && $c !== 'T1' ? $c : 'Unknown';
        }
        foreach ($dims as $dim => $value) {
            $this->db->increment('stats_dims', ['profile_id' => $pid, 'day' => $day, 'dim' => $dim, 'value' => $value]);
        }
    }

    public function recordClick(int $profileId, int $blockId): void
    {
        $day = gmdate('Y-m-d', now());
        $this->db->increment('stats_daily', ['profile_id' => $profileId, 'day' => $day, 'block_id' => $blockId, 'metric' => 'click']);
        $this->db->increment('stats_daily', ['profile_id' => $profileId, 'day' => $day, 'block_id' => 0, 'metric' => 'click']);
    }

    public function recordSignup(int $profileId, int $blockId): void
    {
        $this->db->increment('stats_daily', ['profile_id' => $profileId, 'day' => gmdate('Y-m-d', now()), 'block_id' => $blockId, 'metric' => 'signup']);
    }

    /** Summary for a date range (inclusive, 'Y-m-d'). */
    public function summary(int $profileId, string $from, string $to): array
    {
        $rows = $this->db->all('SELECT day, metric, SUM(count) AS total FROM stats_daily WHERE profile_id = ? AND block_id = 0 AND day >= ? AND day <= ? GROUP BY day, metric', [$profileId, $from, $to]);
        $series = [];
        for ($t = strtotime($from . ' UTC'); $t <= strtotime($to . ' UTC'); $t += 86400) {
            $series[gmdate('Y-m-d', $t)] = ['day' => gmdate('Y-m-d', $t), 'views' => 0, 'visitors' => 0, 'clicks' => 0];
        }
        $totals = ['views' => 0, 'visitors' => 0, 'clicks' => 0];
        foreach ($rows as $r) {
            $k = ['view' => 'views', 'visitor' => 'visitors', 'click' => 'clicks'][$r['metric']] ?? null;
            if ($k && isset($series[$r['day']])) {
                $series[$r['day']][$k] = (int) $r['total'];
                $totals[$k] += (int) $r['total'];
            }
        }
        $totals['ctr'] = $totals['views'] > 0 ? round($totals['clicks'] / $totals['views'] * 100, 1) : 0.0;
        $blocks = $this->db->all('SELECT block_id, SUM(count) AS total FROM stats_daily WHERE profile_id = ? AND block_id > 0 AND metric = ? AND day >= ? AND day <= ? GROUP BY block_id ORDER BY total DESC', [$profileId, 'click', $from, $to]);
        $dims = [];
        foreach ($this->db->all('SELECT dim, value, SUM(count) AS total FROM stats_dims WHERE profile_id = ? AND day >= ? AND day <= ? GROUP BY dim, value ORDER BY total DESC', [$profileId, $from, $to]) as $r) {
            if (count($dims[$r['dim']] ?? []) < 12) {
                $dims[$r['dim']][] = ['value' => $r['value'], 'count' => (int) $r['total']];
            }
        }
        return ['from' => $from, 'to' => $to, 'totals' => $totals, 'series' => array_values($series), 'blocks' => array_map(fn ($b) => ['block_id' => (int) $b['block_id'], 'clicks' => (int) $b['total']], $blocks), 'dimensions' => $dims];
    }

    public function csv(int $profileId, string $from, string $to, array $blockTitles): string
    {
        $s = $this->summary($profileId, $from, $to);
        $f = fopen('php://temp', 'w+');
        fputcsv($f, ['section', 'date_or_key', 'views', 'unique_visitors', 'clicks', 'ctr_percent'], ',', '"', '');
        foreach ($s['series'] as $d) {
            fputcsv($f, ['daily', $d['day'], $d['views'], $d['visitors'], $d['clicks'], $d['views'] ? round($d['clicks'] / $d['views'] * 100, 1) : 0], ',', '"', '');
        }
        foreach ($s['blocks'] as $b) {
            fputcsv($f, ['block', self::csvSafe($blockTitles[$b['block_id']] ?? ('Block #' . $b['block_id'])), '', '', $b['clicks'], ''], ',', '"', '');
        }
        foreach ($s['dimensions'] as $dim => $vals) {
            foreach ($vals as $v) {
                fputcsv($f, [$dim, self::csvSafe($v['value']), $v['count'], '', '', ''], ',', '"', '');
            }
        }
        rewind($f);
        return (string) stream_get_contents($f);
    }

    /** Neutralise spreadsheet formula injection. */
    public static function csvSafe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    public function prune(): void
    {
        $this->db->delete('visitor_hashes', 'day < ?', [gmdate('Y-m-d', now())]);
        $days = $this->settings->int('analytics_retention_days', 730);
        if ($days > 0) {
            $cut = gmdate('Y-m-d', now() - $days * 86400);
            $this->db->delete('stats_daily', 'day < ?', [$cut]);
            $this->db->delete('stats_dims', 'day < ?', [$cut]);
        }
    }
}
