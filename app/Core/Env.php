<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Minimal .env loader. Real environment variables always win over the file,
 * so hosts that inject configuration (Docker, systemd, Passenger) just work.
 */
final class Env
{
    private static array $values = [];
    private static ?string $file = null;

    public static function load(string $file): void
    {
        self::$file = $file;
        self::$values = [];
        if (!is_file($file) || !is_readable($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                continue;
            }
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
                $value = str_replace(['\\n', '\\"'], ["\n", '"'], $value);
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
            }
            self::$values[$key] = $value;
        }
    }

    public static function file(): string
    {
        return self::$file ?? OVILINK_ROOT . '/.env';
    }

    public static function exists(): bool
    {
        return is_file(self::file());
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $env = getenv($key);
        if ($env !== false && $env !== '') {
            return $env;
        }
        return self::$values[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        self::$values[$key] = $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null) {
            return $default;
        }
        return in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::get($key);
        return ($v === null || !is_numeric($v)) ? $default : (int) $v;
    }

    /** Write a fresh .env file (used by the installer). */
    public static function write(string $file, array $pairs): void
    {
        $out = "# OviLink configuration. Generated " . gmdate('Y-m-d H:i') . " UTC.\n# Keep this file private. See .env.example for every option.\n\n";
        foreach ($pairs as $k => $v) {
            $v = (string) $v;
            if ($v === '' || preg_match('/[\s#"\'=]/', $v)) {
                $v = '"' . str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $v) . '"';
            }
            $out .= $k . '=' . $v . "\n";
        }
        if (@file_put_contents($file, $out, LOCK_EX) === false) {
            throw new \RuntimeException('Could not write configuration file: ' . $file);
        }
        @chmod($file, 0600);
        self::load($file);
    }
}
