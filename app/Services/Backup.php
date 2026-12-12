<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\Migrator;

/**
 * Whole-installation backup and restore as a single .zip:
 *   manifest.json, tables/<name>.json, uploads/<files>
 * Backups are database-agnostic, so they also migrate SQLite ⇄ PostgreSQL ⇄ MySQL.
 */
final class Backup
{
    /** Parent tables first so foreign keys are satisfied on restore. */
    public const TABLES = ['settings', 'users', 'profiles', 'blocks', 'uploads', 'domains', 'stats_daily', 'stats_dims', 'subscribers',
        'abuse_reports', 'verification_requests', 'api_tokens', 'webhooks', 'audit_log'];

    public function __construct(private Database $db, private string $uploadsDir = OVILINK_ROOT . '/storage/uploads')
    {
    }

    public function create(string $file): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('The PHP zip extension is required for backups.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Cannot write backup to $file");
        }
        $counts = [];
        foreach (self::TABLES as $t) {
            $rows = $this->db->all('SELECT * FROM ' . $this->db->ident($t));
            $counts[$t] = count($rows);
            $zip->addFromString("tables/$t.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }
        $files = 0;
        foreach (glob($this->uploadsDir . '/*.{webp,jpg,png,gif}', GLOB_BRACE) ?: [] as $f) {
            $zip->addFile($f, 'uploads/' . basename($f));
            $files++;
        }
        $manifest = ['format' => 'ovilink.backup', 'version' => 1, 'app_version' => OVILINK_VERSION, 'created_at' => gmdate('c'), 'driver' => $this->db->driver(), 'tables' => $counts, 'uploads' => $files];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();
        return $manifest;
    }

    /** Restore into this database. Existing data in the backed-up tables is replaced. */
    public function restore(string $file): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($file) !== true) {
            throw new \RuntimeException('Cannot open backup file.');
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (($manifest['format'] ?? '') !== 'ovilink.backup') {
            throw new \RuntimeException('This is not an OviLink backup.');
        }
        (new Migrator($this->db))->migrate();
        $restored = [];
        $this->db->transaction(function () use ($zip, &$restored) {
            foreach (array_reverse(self::TABLES) as $t) {
                $this->db->run('DELETE FROM ' . $this->db->ident($t));
            }
            $this->db->run('DELETE FROM sessions');
            foreach (self::TABLES as $t) {
                $json = $zip->getFromName("tables/$t.json");
                $rows = $json === false ? [] : (json_decode($json, true) ?: []);
                foreach ($rows as $row) {
                    $this->db->insertRaw($t, $row);
                }
                $restored[$t] = count($rows);
            }
        });
        if ($this->db->driver() === 'pgsql') {
            foreach (self::TABLES as $t) {
                if ($this->db->value("SELECT column_name FROM information_schema.columns WHERE table_name = ? AND column_name = 'id'", [$t])) {
                    $this->db->run("SELECT setval(pg_get_serial_sequence('\"$t\"', 'id'), COALESCE((SELECT MAX(id) FROM \"$t\"), 0) + 1, false)");
                }
            }
        }
        if (!is_dir($this->uploadsDir)) {
            mkdir($this->uploadsDir, 0750, true);
        }
        $files = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (preg_match('#^uploads/([a-f0-9]{32}\.(webp|jpg|png|gif))$#', $name, $m)) {
                file_put_contents($this->uploadsDir . '/' . $m[1], (string) $zip->getFromIndex($i));
                $files++;
            }
        }
        $zip->close();
        return ['tables' => $restored, 'uploads' => $files, 'from' => $manifest];
    }
}
