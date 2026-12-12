<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Mail delivery without external libraries.
 *   MAIL_DRIVER=log   (default) writes messages to storage/logs/mail.log
 *   MAIL_DRIVER=mail  uses PHP mail() — works on most cPanel hosts
 *   MAIL_DRIVER=smtp  minimal SMTP client with STARTTLS/implicit TLS + AUTH LOGIN
 */
final class Mailer
{
    public static array $sent = []; // for tests

    public static function configured(): bool
    {
        return in_array(Env::get('MAIL_DRIVER', 'log'), ['mail', 'smtp'], true);
    }

    public static function send(string $to, string $subject, string $text): bool
    {
        $to = str_replace(["\r", "\n"], '', $to);
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $from = Env::get('MAIL_FROM', 'no-reply@' . (parse_url((string) Env::get('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost'));
        $fromName = Env::get('MAIL_FROM_NAME', 'OviLink');
        self::$sent[] = compact('to', 'subject', 'text');
        $driver = Env::get('MAIL_DRIVER', 'log');
        try {
            return match ($driver) {
                'mail' => mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, "From: =?UTF-8?B?" . base64_encode((string) $fromName) . "?= <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0"),
                'smtp' => self::smtp($from, (string) $fromName, $to, $subject, $text),
                default => self::log($to, $subject, $text),
            };
        } catch (\Throwable $e) {
            error_log('OviLink mail failure: ' . $e->getMessage());
            return false;
        }
    }

    private static function log(string $to, string $subject, string $text): bool
    {
        $dir = OVILINK_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return @file_put_contents($dir . '/mail.log', '[' . gmdate('c') . "] To: $to\nSubject: $subject\n\n$text\n" . str_repeat('-', 60) . "\n", FILE_APPEND | LOCK_EX) !== false;
    }

    private static function smtp(string $from, string $fromName, string $to, string $subject, string $text): bool
    {
        $host = (string) Env::get('SMTP_HOST', '');
        $port = Env::int('SMTP_PORT', 587);
        $enc = Env::get('SMTP_ENCRYPTION', $port === 465 ? 'ssl' : 'tls');
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $errstr");
        }
        stream_set_timeout($fp, 10);
        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = static function (string $c, array $ok) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!in_array((int) substr($r, 0, 3), $ok, true)) {
                throw new \RuntimeException('SMTP error after ' . strtok($c, ' ') . ': ' . trim($r));
            }
            return $r;
        };
        $read();
        $ehlo = 'EHLO ' . (gethostname() ?: 'ovilink');
        $cmd($ehlo, [250]);
        if ($enc === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new \RuntimeException('STARTTLS failed');
            }
            $cmd($ehlo, [250]);
        }
        if (Env::get('SMTP_USERNAME')) {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode((string) Env::get('SMTP_USERNAME')), [334]);
            $cmd(base64_encode((string) Env::get('SMTP_PASSWORD')), [235]);
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $headers = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . gmdate('D, d M Y H:i:s') . " +0000\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'ovilink') . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
        $body = chunk_split(base64_encode($text));
        $cmd($headers . "\r\n" . $body . "\r\n.", [250]);
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    }
}
