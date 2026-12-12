<?php
declare(strict_types=1);

namespace OviLink\Core;

use PDO;
use PDOStatement;

/**
 * Thin PDO wrapper. All SQL in OviLink is written to be portable across
 * SQLite, PostgreSQL and MySQL/MariaDB; dialect differences live here and
 * in Schema.
 */
final class Database
{
    private PDO $pdo;
    private string $driver;
    private int $txDepth = 0;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $this->driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($this->driver === 'sqlite') {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA journal_mode = WAL');
            $this->pdo->exec('PRAGMA busy_timeout = 5000');
            $this->pdo->exec('PRAGMA synchronous = NORMAL');
        }
    }

    /** Build a connection from DB_* settings. */
    public static function fromConfig(array $c): self
    {
        $driver = $c['driver'] ?? 'sqlite';
        $opts = [PDO::ATTR_TIMEOUT => 5];
        switch ($driver) {
            case 'sqlite':
                $path = $c['database'] ?? (OVILINK_ROOT . '/storage/database/ovilink.sqlite');
                if ($path !== ':memory:' && !str_starts_with($path, '/') && !preg_match('/^[A-Za-z]:\\\\/', $path)) {
                    $path = OVILINK_ROOT . '/' . $path;
                }
                if ($path !== ':memory:' && !is_dir(dirname($path))) {
                    mkdir(dirname($path), 0750, true);
                }
                $pdo = new PDO('sqlite:' . $path, null, null, $opts);
                break;
            case 'pgsql':
                $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $c['host'] ?? '127.0.0.1', (int) ($c['port'] ?? 5432), $c['database'] ?? 'ovilink');
                if (!empty($c['sslmode'])) {
                    $dsn .= ';sslmode=' . $c['sslmode'];
                }
                $pdo = new PDO($dsn, $c['username'] ?? null, $c['password'] ?? null, $opts);
                $pdo->exec("SET TIME ZONE 'UTC'");
                break;
            case 'mysql':
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'] ?? '127.0.0.1', (int) ($c['port'] ?? 3306), $c['database'] ?? 'ovilink');
                $pdo = new PDO($dsn, $c['username'] ?? null, $c['password'] ?? null, $opts);
                $pdo->exec("SET time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
                break;
            default:
                throw new \InvalidArgumentException("Unsupported DB_DRIVER '$driver'. Use sqlite, pgsql or mysql.");
        }
        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        if (array_is_list($params)) {
            foreach ($params as $i => $v) {
                $stmt->bindValue($i + 1, is_bool($v) ? (int) $v : $v, self::type($v));
            }
        } else {
            foreach ($params as $k => $v) {
                $stmt->bindValue(':' . ltrim((string) $k, ':'), is_bool($v) ? (int) $v : $v, self::type($v));
            }
        }
        $stmt->execute();
        return $stmt;
    }

    private static function type(mixed $v): int
    {
        return match (true) {
            is_int($v) => PDO::PARAM_INT,
            is_bool($v) => PDO::PARAM_INT,
            $v === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : self::normalise($row);
    }

    public function all(string $sql, array $params = []): array
    {
        return array_map([self::class, 'normalise'], $this->run($sql, $params)->fetchAll());
    }

    public function value(string $sql, array $params = []): mixed
    {
        $v = $this->run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Postgres returns numeric strings for BIGINT in some builds; normalise integer-looking ids. */
    private static function normalise(array $row): array
    {
        foreach ($row as $k => $v) {
            if (is_string($v) && ($k === 'id' || str_ends_with((string) $k, '_id') || str_ends_with((string) $k, '_at') || in_array($k, ['position', 'count', 'views', 'clicks', 'is_enabled', 'is_featured', 'is_published', 'size', 'width', 'height', 'visitors', 'total'], true)) && preg_match('/^-?\d+$/', $v)) {
                $row[$k] = (int) $v;
            }
        }
        return $row;
    }

    public function insert(string $table, array $data): int
    {
        $data = array_map(static fn ($v) => is_bool($v) ? (int) $v : $v, $data);
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->ident($table),
            implode(', ', array_map([$this, 'ident'], $cols)),
            implode(', ', array_fill(0, count($cols), '?'))
        );
        if ($this->driver === 'pgsql') {
            return (int) $this->run($sql . ' RETURNING id', array_values($data))->fetchColumn();
        }
        $this->run($sql, array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    /** Insert into a table that has no surrogate id column. */
    public function insertRaw(string $table, array $data): void
    {
        $data = array_map(static fn ($v) => is_bool($v) ? (int) $v : $v, $data);
        $cols = array_keys($data);
        $this->run(sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->ident($table),
            implode(', ', array_map([$this, 'ident'], $cols)),
            implode(', ', array_fill(0, count($cols), '?'))
        ), array_values($data));
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        $data = array_map(static fn ($v) => is_bool($v) ? (int) $v : $v, $data);
        $set = implode(', ', array_map(fn ($c) => $this->ident($c) . ' = ?', array_keys($data)));
        return $this->run("UPDATE {$this->ident($table)} SET $set WHERE $where", array_merge(array_values($data), $params))->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->run("DELETE FROM {$this->ident($table)} WHERE $where", $params)->rowCount();
    }

    /**
     * Portable "increment or create" for counter tables keyed by a unique index.
     * Tries UPDATE first (the common case), INSERTs on miss, and retries the
     * UPDATE if a concurrent request won the INSERT race.
     */
    public function increment(string $table, array $key, string $column = 'count', int $by = 1): void
    {
        $where = implode(' AND ', array_map(fn ($c) => $this->ident($c) . ' = ?', array_keys($key)));
        $sql = "UPDATE {$this->ident($table)} SET {$this->ident($column)} = {$this->ident($column)} + ? WHERE $where";
        if ($this->run($sql, array_merge([$by], array_values($key)))->rowCount() > 0) {
            return;
        }
        try {
            if ($this->driver === 'pgsql' && $this->txDepth > 0) {
                $this->pdo->exec('SAVEPOINT ovl_inc');
            }
            $this->insertRaw($table, $key + [$column => $by]);
            if ($this->driver === 'pgsql' && $this->txDepth > 0) {
                $this->pdo->exec('RELEASE SAVEPOINT ovl_inc');
            }
        } catch (\PDOException $e) {
            if ($this->driver === 'pgsql' && $this->txDepth > 0) {
                $this->pdo->exec('ROLLBACK TO SAVEPOINT ovl_inc');
            }
            if (!self::isUniqueViolation($e)) {
                throw $e;
            }
            $this->run($sql, array_merge([$by], array_values($key)));
        }
    }

    public static function isUniqueViolation(\PDOException $e): bool
    {
        $code = (string) $e->getCode();
        return in_array($code, ['23000', '23505'], true) || str_contains($e->getMessage(), 'UNIQUE constraint');
    }

    public function transaction(callable $fn): mixed
    {
        if ($this->txDepth === 0) {
            $this->pdo->beginTransaction();
        }
        $this->txDepth++;
        try {
            $result = $fn($this);
            $this->txDepth--;
            if ($this->txDepth === 0) {
                $this->pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            $this->txDepth--;
            if ($this->txDepth === 0 && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function ident(string $name): string
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Invalid identifier: ' . $name);
        }
        return $this->driver === 'mysql' ? "`$name`" : '"' . $name . '"';
    }

    /** Case-insensitive LIKE across dialects. */
    public function ilike(): string
    {
        return $this->driver === 'pgsql' ? 'ILIKE' : 'LIKE';
    }

    public function tableExists(string $table): bool
    {
        $sql = match ($this->driver) {
            'sqlite' => "SELECT name FROM sqlite_master WHERE type='table' AND name = ?",
            'pgsql' => "SELECT tablename FROM pg_tables WHERE schemaname = current_schema() AND tablename = ?",
            default => "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
        };
        return $this->value($sql, [$table]) !== null;
    }

    public function serverVersion(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    }
}
