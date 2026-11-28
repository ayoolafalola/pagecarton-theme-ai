<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Theme\ThemeState;

/** File-based version history: one JSON file per version plus a manifest of the current and latest version. */
final class VersionStore
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create version store: {$directory}");
        }
    }

    /**
     * @param list<array<string,mixed>> $operations
     * @param array<string,mixed> $meta
     */
    public function commit(string $id, ThemeState $state, array $operations = [], array $meta = []): int
    {
        $current = $this->pointers($id)['current'];
        $version = $current + 1;
        $state->theme['version'] = $version;
        $this->writeJson($this->themeDirectory($id) . '/' . $version . '.json', [
            'version' => $version,
            'parent_version' => $current > 0 ? $current : null,
            'operations' => $operations,
            'meta' => $meta,
            'created_at' => gmdate(DATE_ATOM),
            'state' => $state->toArray(),
        ]);
        $this->writeJson($this->themeDirectory($id) . '/manifest.json', ['current' => $version, 'latest' => $version]);

        return $version;
    }

    public function current(string $id): ThemeState
    {
        return $this->load($id, $this->pointers($id)['current']);
    }

    public function undo(string $id): ThemeState
    {
        $m = $this->pointers($id);
        if ($m['current'] > 1) {
            $m['current']--;
        }
        $this->writeJson($this->themeDirectory($id) . '/manifest.json', $m);

        return $this->load($id, $m['current']);
    }

    public function redo(string $id): ThemeState
    {
        $m = $this->pointers($id);
        if ($m['current'] < $m['latest']) {
            $m['current']++;
        }
        $this->writeJson($this->themeDirectory($id) . '/manifest.json', $m);

        return $this->load($id, $m['current']);
    }

    public function load(string $id, int $version): ThemeState
    {
        return ThemeState::fromArray($this->event($id, $version)['state']);
    }

    /** @return array<string,mixed> the stored version record, including its state */
    public function event(string $id, int $version): array
    {
        $path = $this->themeDirectory($id) . '/' . $version . '.json';
        if ($version < 1 || $version > $this->pointers($id)['latest'] || !is_file($path)) {
            throw new NotFoundException("Theme version not found: {$id}@{$version}");
        }

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return list<array<string,mixed>> */
    public function history(string $id): array
    {
        $pointers = $this->pointers($id);
        $out = [];
        for ($i = 1; $i <= $pointers['latest']; $i++) {
            $event = $this->event($id, $i);
            unset($event['state']);
            $event += ['meta' => [], 'created_at' => null];
            $event['current'] = $i === $pointers['current'];
            $out[] = $event;
        }

        return $out;
    }

    /** @return array{current:int,latest:int} */
    public function pointers(string $id): array
    {
        $path = $this->themeDirectory($id) . '/manifest.json';
        $manifest = is_file($path) ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [];

        return ['current' => (int) ($manifest['current'] ?? 0), 'latest' => (int) ($manifest['latest'] ?? 0)];
    }

    public function delete(string $id): void
    {
        $dir = $this->themeDirectory($id);
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*') ?: [] as $path) {
            if (!is_file($path) || !unlink($path)) {
                throw new \RuntimeException("Unable to delete theme version data: {$id}");
            }
        }
        if (!rmdir($dir)) {
            throw new \RuntimeException("Unable to delete theme version directory: {$id}");
        }
    }

    /** @param array<string,mixed> $data */
    private function writeJson(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create version directory.');
        }
        $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($temporary, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n", LOCK_EX);
        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException("Unable to write {$path}");
        }
    }

    private function themeDirectory(string $id): string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/i', $id)) {
            throw new \InvalidArgumentException('Theme ID contains unsafe characters.');
        }

        return rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $id;
    }
}
