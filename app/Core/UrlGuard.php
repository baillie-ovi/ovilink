<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * URL validation for user-supplied links, and SSRF protection for any
 * request the server makes on a user's behalf.
 */
final class UrlGuard
{
    private const LINK_SCHEMES = ['http', 'https', 'mailto', 'tel', 'sms'];

    /**
     * Normalise and validate a link a visitor will click.
     * Returns the cleaned URL or null when unsafe/invalid.
     */
    public static function cleanLink(string $url): ?string
    {
        $url = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $url) ?? '');
        if ($url === '' || mb_strlen($url) > 2048) {
            return null;
        }
        if (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            if (preg_match('/^[^\s@\/]+@[^\s@\/]+\.[^\s@\/]+$/', $url)) {
                $url = 'mailto:' . $url;
            } elseif (preg_match('/^\+?[0-9 ()-]{6,}$/', $url)) {
                $url = 'tel:' . preg_replace('/[^0-9+]/', '', $url);
            } else {
                $url = 'https://' . ltrim($url, '/');
            }
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, self::LINK_SCHEMES, true)) {
            return null;
        }
        if ($scheme === 'http' || $scheme === 'https') {
            $parts = parse_url($url);
            $host = $parts['host'] ?? '';
            if ($host === '' || isset($parts['user']) || isset($parts['pass'])) {
                return null; // credentials in URLs are a phishing vector
            }
            if (!self::validHost($host)) {
                return null;
            }
            return $url;
        }
        if ($scheme === 'mailto') {
            $addr = substr($url, 7);
            $addr = explode('?', $addr, 2)[0];
            return filter_var(rawurldecode($addr), FILTER_VALIDATE_EMAIL) ? $url : null;
        }
        // tel: / sms:
        return preg_match('/^(tel|sms):\+?[0-9]{3,20}$/i', $url) ? $url : null;
    }

    public static function validHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }
        $ascii = function_exists('idn_to_ascii') ? (idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: '') : $host;
        return (bool) preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/', $ascii);
    }

    /** Validate a bare hostname a user wants to attach as a custom domain. */
    public static function customDomain(string $host): ?string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('#^https?://#', '', $host) ?? '';
        $host = rtrim(explode('/', $host)[0], '.');
        if (function_exists('idn_to_ascii')) {
            $host = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: '';
        }
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) || !self::validHost($host) || substr_count($host, '.') < 1) {
            return null;
        }
        foreach (['localhost', '.local', '.internal', '.localdomain', '.test', '.invalid', '.example', '.onion', '.arpa'] as $bad) {
            if ($host === ltrim($bad, '.') || str_ends_with($host, $bad)) {
                return null;
            }
        }
        return $host;
    }

    /** True when an IP is safe to connect to from the server (public unicast). */
    public static function isPublicIp(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        // IPv4-mapped IPv6 (::ffff:10.0.0.1) must be checked as IPv4.
        if (preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            $ip = $m[1];
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        $blocked = [
            '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
            '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15',
            '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4', '255.255.255.255/32',
            '::/128', '::1/128', '64:ff9b::/96', '100::/64', '2001::/23', '2001:db8::/32', 'fc00::/7', 'fe80::/10', 'ff00::/8',
        ];
        foreach ($blocked as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return false;
            }
        }
        return true;
    }

    public static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr);
        $ipBin = @inet_pton($ip);
        $netBin = @inet_pton($net);
        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }
        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        if (substr($ipBin, 0, $bytes) !== substr($netBin, 0, $bytes)) {
            return false;
        }
        $rem = $bits % 8;
        if ($rem === 0) {
            return true;
        }
        $mask = chr((0xFF << (8 - $rem)) & 0xFF);
        return (($ipBin[$bytes] & $mask) === ($netBin[$bytes] & $mask));
    }
}
