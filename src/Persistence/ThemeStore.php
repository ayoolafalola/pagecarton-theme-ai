<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Theme\ThemeState;

/**
 * Current theme state plus its full version history.
 *
 * A commit always follows the current version: after an undo, committing discards the versions
 * that redo could have restored. Version metadata records who or what made each change.
 */
interface ThemeStore
{
    public function exists(string $id): bool;

    /** @throws \PageCarton\Application\Exception\NotFoundException */
    public function load(string $id): ThemeState;

    /** @return list<array{id:string,name:string,site_name:string,version:int,pages:list<array{id:string,title:string,path:string}>}> */
    public function list(): array;

    /**
     * Runs $callback while holding an exclusive lock on theme $id, so a read-check-write sequence
     * cannot interleave with another request's.
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function locked(string $id, callable $callback): mixed;

    /**
     * @param list<array<string,mixed>> $operations what produced $state from the current version
     * @param array<string,mixed> $meta e.g. source, summary, instruction, model, ai_log_id
     */
    public function commit(string $id, ThemeState $state, array $operations = [], array $meta = []): int;

    public function undo(string $id): ThemeState;

    public function redo(string $id): ThemeState;

    public function version(string $id, int $version): ThemeState;

    /** @return list<array<string,mixed>> oldest first; each has version, parent_version, operations, meta, created_at, current */
    public function history(string $id): array;

    public function delete(string $id): void;
}
