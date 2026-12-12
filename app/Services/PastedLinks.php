<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\HttpException;
use OviLink\Core\UrlGuard;

final class PastedLinks
{
    /** One URL or "title | URL" per line. No network requests or page scraping. */
    public static function parse(string $input): array
    {
        if (strlen($input) > 12000 || !mb_check_encoding($input, 'UTF-8')) {
            throw new HttpException(422, 'Paste a shorter list of links (up to 12,000 bytes).');
        }
        $rows = [];
        foreach (preg_split('/\R/u', $input) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = explode('|', $line, 2);
            $raw = trim($parts[count($parts) - 1]);
            $url = str_contains($raw, chr(92)) || preg_match('/[\s[:cntrl:]]/u', $raw) ? null : UrlGuard::cleanLink($raw);
            $host = $url === null ? null : parse_url($url, PHP_URL_HOST);
            if (!$host) {
                throw new HttpException(422, 'Line ' . ($i + 1) . ': enter a valid http or https link.');
            }
            $title = count($parts) === 2 ? trim($parts[0]) : $host;
            if ($title === '' || mb_strlen($title) > 100) {
                throw new HttpException(422, 'Line ' . ($i + 1) . ': enter a title between 1 and 100 characters.');
            }
            $rows[$url] ??= ['title' => $title, 'url' => $url];
            if (count($rows) > 20) {
                throw new HttpException(422, 'Import up to 20 different links at a time.');
            }
        }
        if (!$rows) {
            throw new HttpException(422, 'Paste at least one link.');
        }
        return array_values($rows);
    }
}
