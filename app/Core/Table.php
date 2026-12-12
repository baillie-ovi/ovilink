<?php
declare(strict_types=1);

namespace OviLink\Core;

/** Column/index collector used by Schema. */
final class Table
{
    private array $cols = [];
    private array $indexes = [];
    private bool $hasId = false;
    private array $foreign = [];

    public function __construct(private string $name, private string $driver)
    {
    }

    public function id(): self
    {
        $this->hasId = true;
        $this->cols[] = ['id', match ($this->driver) {
            'sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'pgsql' => 'BIGSERIAL PRIMARY KEY',
            default => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
        }];
        return $this;
    }

    private function add(string $name, string $type, bool $nullable, mixed $default): self
    {
        $def = $type . ($nullable ? ' NULL' : ' NOT NULL');
        if ($default !== null) {
            $def .= ' DEFAULT ' . (is_int($default) ? (string) $default : "'" . str_replace("'", "''", (string) $default) . "'");
        }
        $this->cols[] = [$name, $def];
        return $this;
    }

    public function string(string $name, int $len = 255, bool $nullable = false, ?string $default = null): self
    {
        return $this->add($name, $this->driver === 'sqlite' ? 'TEXT' : "VARCHAR($len)", $nullable, $default);
    }

    public function text(string $name, bool $nullable = true): self
    {
        return $this->add($name, $this->driver === 'mysql' ? 'MEDIUMTEXT' : 'TEXT', $nullable, null);
    }

    public function int(string $name, bool $nullable = false, ?int $default = null): self
    {
        return $this->add($name, $this->driver === 'sqlite' ? 'INTEGER' : 'BIGINT', $nullable, $default);
    }

    public function bool(string $name, bool $default = false): self
    {
        return $this->add($name, $this->driver === 'sqlite' ? 'INTEGER' : 'SMALLINT', false, $default ? 1 : 0);
    }

    /** Foreign key to another table's id; cascades on delete by default. */
    public function foreignId(string $name, string $table, bool $nullable = false, string $onDelete = 'CASCADE'): self
    {
        $type = match ($this->driver) {
            'sqlite' => 'INTEGER',
            'pgsql' => 'BIGINT',
            default => 'BIGINT UNSIGNED',
        };
        $this->add($name, $type, $nullable, null);
        $this->foreign[] = [$name, $table, $onDelete];
        $this->index([$name]);
        return $this;
    }

    public function index(array $cols, ?string $name = null): self
    {
        $this->indexes[] = [false, $cols, $name];
        return $this;
    }

    public function unique(array $cols, ?string $name = null): self
    {
        $this->indexes[] = [true, $cols, $name];
        return $this;
    }

    public function columnSql(Database $db): array
    {
        return array_map(fn ($c) => $db->ident($c[0]) . ' ' . $c[1], $this->cols);
    }

    public function indexSql(Database $db): array
    {
        $out = [];
        foreach ($this->indexes as [$unique, $cols, $name]) {
            $name ??= $this->name . '_' . implode('_', $cols) . ($unique ? '_uq' : '_ix');
            $out[] = sprintf(
                'CREATE %sINDEX %s ON %s (%s)',
                $unique ? 'UNIQUE ' : '',
                $db->ident(substr($name, 0, 60)),
                $db->ident($this->name),
                implode(', ', array_map([$db, 'ident'], $cols))
            );
        }
        return $out;
    }

    public function toSql(Database $db): array
    {
        $parts = $this->columnSql($db);
        foreach ($this->foreign as [$col, $table, $onDelete]) {
            $parts[] = sprintf('FOREIGN KEY (%s) REFERENCES %s(%s) ON DELETE %s', $db->ident($col), $db->ident($table), $db->ident('id'), $onDelete);
        }
        $sql = 'CREATE TABLE ' . $db->ident($this->name) . " (\n  " . implode(",\n  ", $parts) . "\n)";
        if ($this->driver === 'mysql') {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        }
        return array_merge([$sql], $this->indexSql($db));
    }
}
