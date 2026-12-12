<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Tiny portable DDL builder used by migrations.
 *
 *   $schema->create('things', function (Table $t) {
 *       $t->id(); $t->string('name', 120); $t->int('created_at');
 *       $t->unique(['name']);
 *   });
 */
final class Schema
{
    public function __construct(private Database $db)
    {
    }

    public function create(string $name, callable $define): void
    {
        $t = new Table($name, $this->db->driver());
        $define($t);
        foreach ($t->toSql($this->db) as $sql) {
            $this->db->pdo()->exec($sql);
        }
    }

    public function drop(string $name): void
    {
        $this->db->pdo()->exec('DROP TABLE IF EXISTS ' . $this->db->ident($name));
    }

    public function addColumn(string $table, callable $define): void
    {
        $t = new Table($table, $this->db->driver());
        $define($t);
        foreach ($t->columnSql($this->db) as $col) {
            $this->db->pdo()->exec('ALTER TABLE ' . $this->db->ident($table) . ' ADD COLUMN ' . $col);
        }
        foreach ($t->indexSql($this->db) as $sql) {
            $this->db->pdo()->exec($sql);
        }
    }
}
