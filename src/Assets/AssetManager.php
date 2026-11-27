<?php

declare(strict_types=1);

namespace PageCarton\Assets;

final class AssetManager
{
    private const MIME_EXTENSIONS = ['image/jpeg' => 'jpg','image/png' => 'png','image/webp' => 'webp','image/gif' => 'gif','image/svg+xml' => 'svg','image/vnd.microsoft.icon' => 'ico','image/x-icon' => 'ico','application/ico' => 'ico','application/x-ico' => 'ico','font/woff2' => 'woff2'];

    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create asset store: {$directory}");
        }
    }

    public function import(string $id, string $source, string $alt = ''): array
    {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/i', $id)) {
            throw new \InvalidArgumentException('Asset ID contains unsafe characters.');
        }
        $real = realpath($source);
        if ($real === false || !is_file($real)) {
            throw new \InvalidArgumentException('Asset source does not exist.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($real);
        $extension = self::MIME_EXTENSIONS[$mime] ?? null;
        if ($extension === null) {
            throw new \InvalidArgumentException("Unsupported asset type: {$mime}");
        }
        $name = $id . '.' . $extension;
        $destination = rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
        if (!copy($real, $destination)) {
            throw new \RuntimeException('Unable to copy asset.');
        }
        return ['type' => str_starts_with($mime, 'image/') ? 'image' : 'font','src' => 'assets/media/' . $name,'storage_path' => $destination,'mime_type' => $mime,'alt' => $alt,'sha256' => hash_file('sha256', $destination)];
    }

    /** Returns the real path of a file this manager stored, or null for any path outside the asset directory. */
    public function resolve(string $path): ?string
    {
        if ($path === '') {
            return null;
        }
        $real = realpath($path);
        $root = realpath($this->directory);
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $real;
    }

    public function owns(string $path): bool
    {
        return $this->resolve($path) !== null;
    }

    /** Throws when any asset points at a file this manager did not store. */
    public function assertOwned(array $assets): void
    {
        foreach ($assets as $id => $asset) {
            if (!is_array($asset) || !array_key_exists('storage_path', $asset)) {
                continue;
            }
            if (!$this->owns((string) $asset['storage_path'])) {
                throw new \InvalidArgumentException("Asset {$id} points outside the asset store.");
            }
        }
    }

    /** Copy of the assets with any storage_path outside the asset directory removed. */
    public function trusted(array $assets): array
    {
        foreach ($assets as $id => $asset) {
            if (is_array($asset) && array_key_exists('storage_path', $asset)) {
                $real = $this->resolve((string) $asset['storage_path']);
                if ($real === null) {
                    unset($assets[$id]['storage_path']);
                } else {
                    $assets[$id]['storage_path'] = $real;
                }
            }
        }
        return $assets;
    }

    public function export(array $assets): array
    {
        $files = [];
        foreach ($assets as $id => $asset) {
            $real = $this->resolve((string) ($asset['storage_path'] ?? ''));
            if ($real === null) {
                throw new \RuntimeException("Invalid stored asset: {$id}");
            }
            $target = (string) ($asset['src'] ?? '');
            if (str_contains($target, '..') || str_starts_with($target, '/')) {
                throw new \RuntimeException("Unsafe asset target: {$target}");
            }
            $files[$target] = (string) file_get_contents($real);
        }
        ksort($files);
        return $files;
    }
}
