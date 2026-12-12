<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Runs PHP migration files from database/migrations in filename order.
 * Each file returns ['up' => fn(Schema $s, Database $db)].
 */
final class Migrator
{
    public function __construct(private Database $db, private string $dir = OVILINK_ROOT . '/database/migrations')
    {
    }

    private function ensureTable(): void
    {
        if (!$this->db->tableExists('migrations')) {
            (new Schema($this->db))->create('migrations', function (Table $t) {
                $t->string('name', 190);
                $t->int('ran_at');
                $t->unique(['name']);
            });
        }
    }

    public function pending(): array
    {
        $this->ensureTable();
        $ran = array_column($this->db->all('SELECT name FROM migrations'), 'name');
        $files = glob($this->dir . '/*.php') ?: [];
        sort($files, SORT_STRING);
        return array_values(array_filter($files, fn ($f) => !in_array(basename($f, '.php'), $ran, true)));
    }

    /** @return string[] names of migrations applied */
    public function migrate(): array
    {
        $done = [];
        foreach ($this->pending() as $file) {
            $migration = require $file;
            $name = basename($file, '.php');
            $apply = function () use ($migration, $name) {
                ($migration['up'])(new Schema($this->db), $this->db);
                $this->db->insertRaw('migrations', ['name' => $name, 'ran_at' => time()]);
            };
            // MySQL commits DDL implicitly, so transactions only help elsewhere.
            if ($this->db->driver() === 'mysql') {
                $apply();
            } else {
                $this->db->transaction($apply);
            }
            $done[] = $name;
        }
        return $done;
    }
}
