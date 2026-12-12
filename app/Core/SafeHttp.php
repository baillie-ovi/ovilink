<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Outbound HTTP for webhooks and integrations, with SSRF protection:
 *  - http/https only, standard ports only (80/443 unless configured)
 *  - DNS is resolved once, every address must be public, and the
 *    connection is pinned to the checked IP (defeats DNS rebinding)
 *  - redirects are not followed
 *  - small timeouts and response size cap
 */
final class SafeHttp
{
    /** @var callable|null test seam: fn(string $host): string[] */
    public static $resolver = null;
    /** @var callable|null test seam: fn(array $request): array */
    public static $transport = null;

    public static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        if (self::$resolver) {
            return (self::$resolver)($host);
        }
        $ips = [];
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $r) {
            if (isset($r['ip'])) {
                $ips[] = $r['ip'];
            }
            if (isset($r['ipv6'])) {
                $ips[] = $r['ipv6'];
            }
        }
        if (!$ips) {
            $fallback = gethostbynamel($host) ?: [];
            $ips = $fallback;
        }
        return array_values(array_unique($ips));
    }

    /**
     * @return array{ok:bool,status:int,body:string,error:?string}
     */
    public static function post(string $url, string $body, array $headers = [], int $timeout = 5): array
    {
        return self::request('POST', $url, $body, $headers, $timeout);
    }

    public static function request(string $method, string $url, string $body = '', array $headers = [], int $timeout = 5): array
    {
        $fail = static fn (string $err) => ['ok' => false, 'status' => 0, 'body' => '', 'error' => $err];
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
            return $fail('Only http(s) URLs without credentials are allowed');
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $allowedPorts = array_map('intval', explode(',', Env::get('OUTBOUND_ALLOWED_PORTS', '80,443') ?? '80,443'));
        if (!in_array($port, $allowedPorts, true)) {
            return $fail('Port not allowed');
        }
        $ips = self::resolve($host);
        if (!$ips) {
            return $fail('Host did not resolve');
        }
        $allowPrivate = Env::bool('OUTBOUND_ALLOW_PRIVATE', false);
        foreach ($ips as $ip) {
            if (!$allowPrivate && !UrlGuard::isPublicIp($ip)) {
                return $fail('Destination resolves to a private or reserved address');
            }
        }
        $req = ['method' => $method, 'url' => $url, 'host' => $host, 'port' => $port, 'ip' => $ips[0], 'body' => $body, 'headers' => $headers, 'timeout' => $timeout];
        if (self::$transport) {
            return (self::$transport)($req);
        }
        if (!function_exists('curl_init')) {
            return $fail('cURL extension not available');
        }
        $ch = curl_init($url);
        $hdr = [];
        foreach ($headers as $k => $v) {
            $hdr[] = $k . ': ' . str_replace(["\r", "\n"], '', (string) $v);
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $method === 'GET' ? null : $body,
            CURLOPT_HTTPHEADER => $hdr,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeout),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (str_contains($ips[0], ':') ? '[' . $ips[0] . ']' : $ips[0])],
            CURLOPT_USERAGENT => 'OviLink/' . OVILINK_VERSION . ' (+https://links.ovistack.co)',
            CURLOPT_MAXFILESIZE => 1_000_000,
            CURLOPT_NOPROXY => '*',
        ]);
        $out = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($out === false) {
            return $fail($err ?: 'Request failed');
        }
        return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => substr((string) $out, 0, 100_000), 'error' => null];
    }
}
