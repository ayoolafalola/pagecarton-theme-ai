<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Theme\ThemeState;

final class JsonThemeRepository implements ThemeRepositoryInterface
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create repository: {$directory}");
        }
    }

    public function save(string $id, ThemeState $theme): void
    {
        $path = $this->path($id);
        $temporary = tempnam($this->directory, '.theme-');
        if ($temporary === false) {
            throw new \RuntimeException('Unable to create temporary theme file.');
        }
        try {
            if (file_put_contents($temporary, $theme->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX) === false || !rename($temporary, $path)) {
                throw new \RuntimeException("Unable to save theme: {$id}");
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public function load(string $id): ThemeState
    {
        $path = $this->path($id);
        if (!is_file($path)) {
            throw new NotFoundException("Theme not found: {$id}");
        }
        return ThemeState::fromArray(json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR));
    }

    public function exists(string $id): bool
    {
        return is_file($this->path($id));
    }

    public function list(): array
    {
        $themes = [];
        foreach (glob(rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
            $id = basename($path, '.json');
            try {
                $theme = $this->load($id);
                $themes[] = ['id' => $id,'name' => (string) ($theme->theme['name'] ?? $id),'site_name' => (string) ($theme->site['name'] ?? ''),'version' => (int) ($theme->theme['version'] ?? 1),'pages' => array_map(fn($page) => ['id' => $page->id,'title' => $page->title,'path' => $page->path], $theme->pages)];
            } catch (\Throwable) {
                continue;
            }
        }
        usort($themes, fn($a, $b) => strcmp($a['id'], $b['id']));
        return $themes;
    }

    public function delete(string $id): void
    {
        $path = $this->path($id);
        if (is_file($path) && !unlink($path)) {
            throw new \RuntimeException("Unable to delete theme: {$id}");
        }
    }

    private function path(string $id): string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/i', $id)) {
            throw new \InvalidArgumentException('Theme ID contains unsafe characters.');
        }
        return rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $id . '.json';
    }
}
