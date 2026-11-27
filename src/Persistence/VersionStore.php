<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Theme\ThemeState;

final class VersionStore
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create version store: {$directory}");
        }
    }

    public function commit(string $id, ThemeState $state, array $operations = []): int
    {
        $manifest = $this->manifest($id);
        $version = ((int) ($manifest['current'] ?? 0)) + 1;
        $state->theme['version'] = $version;
        $dir = $this->themeDirectory($id);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create version directory.');
        }
        file_put_contents($dir . '/' . $version . '.json', json_encode(['version' => $version,'parent_version' => $manifest['current'] ?? null,'operations' => $operations,'state' => $state->toArray()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n", LOCK_EX);
        $manifest = ['current' => $version,'latest' => $version];
        $this->writeManifest($id, $manifest);
        return $version;
    }

    public function current(string $id): ThemeState
    {
        $m = $this->manifest($id);
        return $this->load($id, (int) ($m['current'] ?? 0));
    }

    public function undo(string $id): ThemeState
    {
        $m = $this->manifest($id);
        if (($m['current'] ?? 0) > 1) {
            $m['current']--;
        }
        $this->writeManifest($id, $m);
        return $this->load($id, (int) $m['current']);
    }

    public function redo(string $id): ThemeState
    {
        $m = $this->manifest($id);
        if (($m['current'] ?? 0) < ($m['latest'] ?? 0)) {
            $m['current']++;
        }
        $this->writeManifest($id, $m);
        return $this->load($id, (int) $m['current']);
    }

    public function load(string $id, int $version): ThemeState
    {
        if ($version < 1) {
            throw new \RuntimeException("No versions for theme: {$id}");
        }
        $path = $this->themeDirectory($id) . '/' . $version . '.json';
        if (!is_file($path)) {
            throw new \RuntimeException("Theme version not found: {$id}@{$version}");
        }
        $event = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        return ThemeState::fromArray($event['state']);
    }

    public function history(string $id): array
    {
        $m = $this->manifest($id);
        $out = [];
        for ($i = 1;$i <= ($m['latest'] ?? 0);$i++) {
            $event = json_decode((string) file_get_contents($this->themeDirectory($id) . '/' . $i . '.json'), true, 512, JSON_THROW_ON_ERROR);
            unset($event['state']);
            $out[] = $event;
        }
        return $out;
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

    private function manifest(string $id): array
    {
        $path = $this->themeDirectory($id) . '/manifest.json';
        return is_file($path) ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : ['current' => 0,'latest' => 0];
    }

    private function writeManifest(string $id, array $manifest): void
    {
        $dir = $this->themeDirectory($id);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Unable to create version directory.');
        }
        file_put_contents($dir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n", LOCK_EX);
    }

    private function themeDirectory(string $id): string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/i', $id)) {
            throw new \InvalidArgumentException('Theme ID contains unsafe characters.');
        }
        return rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $id;
    }
}
