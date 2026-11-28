<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Theme\ThemeState;

/** Theme store backed by plain JSON files, with an exclusive file lock per theme for writes. */
final class JsonThemeStore implements ThemeStore
{
    private readonly JsonThemeRepository $themes;

    private readonly VersionStore $versions;

    /** @var array<string,resource> */
    private array $locks = [];

    public function __construct(private readonly string $directory)
    {
        $this->themes = new JsonThemeRepository($directory . '/themes');
        $this->versions = new VersionStore($directory . '/versions');
    }

    public function exists(string $id): bool
    {
        return $this->themes->exists($id);
    }

    public function load(string $id): ThemeState
    {
        return $this->themes->load($id);
    }

    public function list(): array
    {
        return $this->themes->list();
    }

    public function locked(string $id, callable $callback): mixed
    {
        if (isset($this->locks[$id])) {
            return $callback();
        }
        $dir = $this->directory . '/locks';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create the lock directory.');
        }
        $this->themes->exists($id); // validates the id before it becomes part of a path
        $handle = fopen($dir . '/' . $id . '.lock', 'c');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new \RuntimeException("Unable to lock theme: {$id}");
        }
        $this->locks[$id] = $handle;
        try {
            return $callback();
        } finally {
            unset($this->locks[$id]);
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function commit(string $id, ThemeState $state, array $operations = [], array $meta = []): int
    {
        return $this->locked($id, function () use ($id, $state, $operations, $meta): int {
            $version = $this->versions->commit($id, $state, $operations, $meta);
            $state->theme['version'] = $version;
            $this->themes->save($id, $state);

            return $version;
        });
    }

    public function undo(string $id): ThemeState
    {
        return $this->locked($id, function () use ($id): ThemeState {
            $state = $this->versions->undo($id);
            $this->themes->save($id, $state);

            return $state;
        });
    }

    public function redo(string $id): ThemeState
    {
        return $this->locked($id, function () use ($id): ThemeState {
            $state = $this->versions->redo($id);
            $this->themes->save($id, $state);

            return $state;
        });
    }

    public function version(string $id, int $version): ThemeState
    {
        return $this->versions->load($id, $version);
    }

    public function history(string $id): array
    {
        return $this->versions->history($id);
    }

    /** @return array{current:int,latest:int} */
    public function pointers(string $id): array
    {
        return $this->versions->pointers($id);
    }

    /** @return array<string,mixed> */
    public function event(string $id, int $version): array
    {
        return $this->versions->event($id, $version);
    }

    public function delete(string $id): void
    {
        $this->locked($id, function () use ($id): void {
            $this->themes->delete($id);
            $this->versions->delete($id);
        });
    }
}
