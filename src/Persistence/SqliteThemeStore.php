<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Operations\OperationApplier;
use PageCarton\Theme\ThemeState;

/**
 * SQLite theme store.
 *
 * Each version records the operations that produced it; a full snapshot is kept for the first
 * version, for versions with no operations (restores, imports) and at least every
 * SNAPSHOT_INTERVAL versions. Older versions are rebuilt by replaying operations from the nearest
 * snapshot, and every rebuilt state is checked against the hash stored when it was committed.
 */
final class SqliteThemeStore implements ThemeStore
{
    public const SNAPSHOT_INTERVAL = 20;

    private const ID_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,63}$/i';

    private int $transactionDepth = 0;

    public function __construct(private readonly \PDO $pdo, private readonly OperationApplier $applier = new OperationApplier())
    {
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->migrate();
    }

    public static function open(string $path): self
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Unable to create database directory: {$dir}");
        }
        $pdo = new \PDO('sqlite:' . $path);
        $pdo->exec('PRAGMA journal_mode = WAL');

        return new self($pdo);
    }

    public function pdo(): \PDO
    {
        return $this->pdo;
    }

    public function exists(string $id): bool
    {
        return $this->row($id) !== null;
    }

    public function load(string $id): ThemeState
    {
        $row = $this->row($id);
        if ($row === null) {
            throw new NotFoundException("Theme not found: {$id}");
        }

        return ThemeState::fromArray($this->decode((string) $row['state']));
    }

    public function list(): array
    {
        $themes = [];
        foreach ($this->pdo->query('SELECT id, state FROM themes ORDER BY id') ?: [] as $row) {
            $theme = ThemeState::fromArray($this->decode((string) $row['state']));
            $themes[] = [
                'id' => (string) $row['id'],
                'name' => (string) ($theme->theme['name'] ?? $row['id']),
                'site_name' => (string) ($theme->site['name'] ?? ''),
                'version' => (int) ($theme->theme['version'] ?? 1),
                'pages' => array_map(fn($page) => ['id' => $page->id, 'title' => $page->title, 'path' => $page->path], $theme->pages),
            ];
        }

        return $themes;
    }

    public function locked(string $id, callable $callback): mixed
    {
        $this->assertId($id);
        if ($this->transactionDepth > 0) {
            $this->transactionDepth++;
            try {
                return $callback();
            } finally {
                $this->transactionDepth--;
            }
        }
        // IMMEDIATE takes the write lock up front, so two requests cannot both read version N and write N+1.
        $this->pdo->exec('BEGIN IMMEDIATE');
        $this->transactionDepth = 1;
        try {
            $result = $callback();
            $this->pdo->exec('COMMIT');

            return $result;
        } catch (\Throwable $error) {
            $this->pdo->exec('ROLLBACK');
            throw $error;
        } finally {
            $this->transactionDepth = 0;
        }
    }

    public function commit(string $id, ThemeState $state, array $operations = [], array $meta = []): int
    {
        return $this->locked($id, function () use ($id, $state, $operations, $meta): int {
            $row = $this->row($id);
            $current = (int) ($row['current_version'] ?? 0);
            $version = $current + 1;
            $state->theme['version'] = $version;
            // Committing after an undo discards the versions redo could have restored.
            $this->pdo->prepare('DELETE FROM versions WHERE theme_id = ? AND version >= ?')->execute([$id, $version]);
            $this->writeTheme($id, $state, $version, $version, $row === null);
            $this->insertVersion($id, $version, $current > 0 ? $current : null, $operations, $state, $meta, gmdate(DATE_ATOM), $this->needsSnapshot($id, $version, $operations));

            return $version;
        });
    }

    public function undo(string $id): ThemeState
    {
        return $this->locked($id, function () use ($id): ThemeState {
            $row = $this->requireRow($id);
            $target = max(1, (int) $row['current_version'] - 1);

            return $this->moveTo($id, $target, (int) $row['latest_version']);
        });
    }

    public function redo(string $id): ThemeState
    {
        return $this->locked($id, function () use ($id): ThemeState {
            $row = $this->requireRow($id);
            $target = min((int) $row['latest_version'], (int) $row['current_version'] + 1);

            return $this->moveTo($id, $target, (int) $row['latest_version']);
        });
    }

    public function version(string $id, int $version): ThemeState
    {
        $snapshot = $this->fetch(
            'SELECT version, snapshot FROM versions WHERE theme_id = ? AND version <= ? AND snapshot IS NOT NULL ORDER BY version DESC LIMIT 1',
            [$id, $version],
        );
        $target = $this->fetch('SELECT state_hash FROM versions WHERE theme_id = ? AND version = ?', [$id, $version]);
        if ($snapshot === null || $target === null) {
            throw new NotFoundException("Theme version not found: {$id}@{$version}");
        }
        $state = ThemeState::fromArray($this->decode((string) $snapshot['snapshot']));
        $statement = $this->pdo->prepare('SELECT version, operations FROM versions WHERE theme_id = ? AND version > ? AND version <= ? ORDER BY version');
        $statement->execute([$id, (int) $snapshot['version'], $version]);
        foreach ($statement as $step) {
            $state = $this->applier->applyMany($state, $this->decode((string) $step['operations']));
            $state->theme['version'] = (int) $step['version'];
        }
        if (!hash_equals((string) $target['state_hash'], self::hash($state))) {
            throw new \RuntimeException("Version {$version} of {$id} could not be rebuilt exactly; its history may be damaged.");
        }

        return $state;
    }

    public function history(string $id): array
    {
        $row = $this->requireRow($id);
        $statement = $this->pdo->prepare('SELECT version, parent_version, operations, meta, created_at FROM versions WHERE theme_id = ? ORDER BY version');
        $statement->execute([$id]);
        $history = [];
        foreach ($statement as $version) {
            $history[] = [
                'version' => (int) $version['version'],
                'parent_version' => $version['parent_version'] === null ? null : (int) $version['parent_version'],
                'operations' => $this->decode((string) $version['operations']),
                'meta' => $this->decode((string) $version['meta']),
                'created_at' => $version['created_at'],
                'current' => (int) $version['version'] === (int) $row['current_version'],
            ];
        }

        return $history;
    }

    public function delete(string $id): void
    {
        $this->locked($id, function () use ($id): void {
            $this->pdo->prepare('DELETE FROM versions WHERE theme_id = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM themes WHERE id = ?')->execute([$id]);
        });
    }

    /**
     * Imports one historical version as-is (used when migrating from the JSON store). Versions must
     * be imported in order; a snapshot is stored whenever replaying $operations would not reproduce
     * $state exactly.
     *
     * @param list<array<string,mixed>> $operations
     * @param array<string,mixed> $meta
     */
    public function importVersion(string $id, int $version, ?int $parent, array $operations, ThemeState $state, array $meta, string $createdAt): void
    {
        $this->locked($id, function () use ($id, $version, $parent, $operations, $state, $meta, $createdAt): void {
            $state->theme['version'] = $version;
            $snapshot = $this->needsSnapshot($id, $version, $operations);
            if (!$snapshot) {
                try {
                    $rebuilt = $this->applier->applyMany($this->version($id, $version - 1), $operations);
                    $rebuilt->theme['version'] = $version;
                    $snapshot = self::hash($rebuilt) !== self::hash($state);
                } catch (\Throwable) {
                    $snapshot = true;
                }
            }
            $this->writeTheme($id, $state, $version, $version, !$this->exists($id));
            $this->insertVersion($id, $version, $parent, $operations, $state, $meta, $createdAt, $snapshot);
        });
    }

    /** Points the theme at $current after an import whose last version is not the current one. */
    public function setPointers(string $id, int $current, int $latest): void
    {
        $this->locked($id, function () use ($id, $current, $latest): void {
            $this->moveTo($id, $current, $latest);
        });
    }

    /** Hash of a state in its stored JSON form, so in-memory and replayed states compare equal. */
    public static function hash(ThemeState $state): string
    {
        $normalized = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return hash('sha256', json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
    }

    private function moveTo(string $id, int $target, int $latest): ThemeState
    {
        $state = $this->version($id, $target);
        $this->pdo->prepare('UPDATE themes SET state = ?, current_version = ?, latest_version = ?, updated_at = ? WHERE id = ?')
            ->execute([$this->encode($state->toArray()), $target, $latest, gmdate(DATE_ATOM), $id]);

        return $state;
    }

    /** @param list<array<string,mixed>> $operations */
    private function needsSnapshot(string $id, int $version, array $operations): bool
    {
        if ($version === 1 || $operations === []) {
            return true;
        }
        $last = $this->fetch('SELECT MAX(version) AS version FROM versions WHERE theme_id = ? AND version < ? AND snapshot IS NOT NULL', [$id, $version]);

        return $version - (int) ($last['version'] ?? 0) >= self::SNAPSHOT_INTERVAL;
    }

    /**
     * @param list<array<string,mixed>> $operations as applied; replayed only when there is no snapshot
     * @param array<string,mixed> $meta
     */
    private function insertVersion(string $id, int $version, ?int $parent, array $operations, ThemeState $state, array $meta, string $createdAt, bool $snapshot): void
    {
        $this->pdo->prepare('INSERT INTO versions (theme_id, version, parent_version, operations, snapshot, state_hash, meta, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $id,
                $version,
                $parent,
                $this->encode($operations),
                $snapshot ? $this->encode($state->toArray()) : null,
                self::hash($state),
                $this->encode($meta === [] ? new \stdClass() : $meta),
                $createdAt,
            ]);
    }

    private function writeTheme(string $id, ThemeState $state, int $current, int $latest, bool $insert): void
    {
        $now = gmdate(DATE_ATOM);
        if ($insert) {
            $this->pdo->prepare('INSERT INTO themes (id, state, current_version, latest_version, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$id, $this->encode($state->toArray()), $current, $latest, $now, $now]);

            return;
        }
        $this->pdo->prepare('UPDATE themes SET state = ?, current_version = ?, latest_version = ?, updated_at = ? WHERE id = ?')
            ->execute([$this->encode($state->toArray()), $current, $latest, $now, $id]);
    }

    /** @return array<string,mixed>|null */
    private function row(string $id): ?array
    {
        $this->assertId($id);

        return $this->fetch('SELECT * FROM themes WHERE id = ?', [$id]);
    }

    /** @return array<string,mixed> */
    private function requireRow(string $id): array
    {
        return $this->row($id) ?? throw new NotFoundException("Theme not found: {$id}");
    }

    /**
     * @param list<mixed> $params
     * @return array<string,mixed>|null
     */
    private function fetch(string $sql, array $params): ?array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    private function encode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    /** @return array<mixed> */
    private function decode(string $json): array
    {
        $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($value) ? $value : [];
    }

    private function assertId(string $id): void
    {
        if (!preg_match(self::ID_PATTERN, $id)) {
            throw new \InvalidArgumentException('Theme ID contains unsafe characters.');
        }
    }

    private function migrate(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version INTEGER PRIMARY KEY, applied_at TEXT NOT NULL)');
        $applied = (int) $this->pdo->query('SELECT COALESCE(MAX(version), 0) FROM schema_migrations')->fetchColumn();
        $migrations = [
            1 => [
                'CREATE TABLE themes (id TEXT PRIMARY KEY, state TEXT NOT NULL, current_version INTEGER NOT NULL, latest_version INTEGER NOT NULL, created_at TEXT NOT NULL, updated_at TEXT NOT NULL)',
                'CREATE TABLE versions (theme_id TEXT NOT NULL REFERENCES themes(id) ON DELETE CASCADE, version INTEGER NOT NULL, parent_version INTEGER, operations TEXT NOT NULL, snapshot TEXT, state_hash TEXT NOT NULL, meta TEXT NOT NULL, created_at TEXT NOT NULL, PRIMARY KEY (theme_id, version))',
            ],
        ];
        foreach ($migrations as $version => $statements) {
            if ($version <= $applied) {
                continue;
            }
            $this->pdo->exec('BEGIN');
            foreach ($statements as $sql) {
                $this->pdo->exec($sql);
            }
            $this->pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)')->execute([$version, gmdate(DATE_ATOM)]);
            $this->pdo->exec('COMMIT');
        }
    }
}
