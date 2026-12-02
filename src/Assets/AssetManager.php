<?php

declare(strict_types=1);

namespace PageCarton\Assets;

/**
 * Content-addressed store for uploaded theme files.
 *
 * Theme data never holds a server path. An asset record names its stored file by `file` (the
 * SHA-256 of its bytes plus an extension), and only this class turns that name into a path,
 * always inside the store directory.
 */
final class AssetManager
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/svg+xml' => 'svg',
        'image/vnd.microsoft.icon' => 'ico',
        'image/x-icon' => 'ico',
        'application/ico' => 'ico',
        'application/x-ico' => 'ico',
        'font/woff2' => 'woff2',
    ];

    /** Stored file names: letters, digits, dot, dash and underscore; no directory parts. */
    private const FILE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}\.[a-z0-9]{2,5}$/';

    private const ID_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,63}$/i';

    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Unable to create asset store: {$directory}");
        }
    }

    /** @return array{type:string,src:string,file:string,mime_type:string,alt:string,sha256:string} */
    public function import(string $id, string $source, string $alt = ''): array
    {
        if (!preg_match(self::ID_PATTERN, $id)) {
            throw new \InvalidArgumentException('Asset ID contains unsafe characters.');
        }
        $real = realpath($source);
        if ($real === false || !is_file($real)) {
            throw new \InvalidArgumentException('Asset source does not exist.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($real);
        $extension = self::MIME_EXTENSIONS[$mime] ?? null;
        if ($extension === null) {
            throw new \InvalidArgumentException("Unsupported asset type: {$mime}");
        }
        $sha256 = (string) hash_file('sha256', $real);
        $file = $sha256 . '.' . $extension;
        $destination = $this->directory() . DIRECTORY_SEPARATOR . $file;
        if (!is_file($destination) && !copy($real, $destination)) {
            throw new \RuntimeException('Unable to copy asset.');
        }

        return [
            'type' => str_starts_with($mime, 'image/') ? 'image' : 'font',
            'src' => 'assets/media/' . $id . '.' . $extension,
            'file' => $file,
            'mime_type' => $mime,
            'alt' => $alt,
            'sha256' => $sha256,
        ];
    }

    /** Whether $file is a safe stored-file name (it may still not exist). */
    public static function isSafeFileName(string $file): bool
    {
        return preg_match(self::FILE_PATTERN, $file) === 1;
    }

    /** The stored file name an asset record points at, or null when it names none or an unsafe one. */
    public static function fileName(mixed $asset): ?string
    {
        if (!is_array($asset)) {
            return null;
        }
        $file = (string) ($asset['file'] ?? '');

        return self::isSafeFileName($file) ? $file : null;
    }

    /** URL the editor serves a stored asset from, or null when the record names no stored file. */
    public static function previewUrl(mixed $asset): ?string
    {
        $demo = DemoImages::fileOf($asset);
        if ($demo !== null) {
            return DemoImages::has($demo) ? '/assets/demo/' . $demo : null;
        }
        $file = self::fileName($asset);

        return $file === null ? null : '/media/' . $file;
    }

    /** Absolute path of a stored file by name, or null when the name is unsafe or the file is missing. */
    public function pathOf(string $file): ?string
    {
        if (!self::isSafeFileName($file)) {
            return null;
        }
        $path = $this->directory() . DIRECTORY_SEPARATOR . $file;
        $real = realpath($path);
        $root = realpath($this->directory());
        if ($real === false || $root === false || !is_file($real) || dirname($real) !== $root) {
            return null;
        }

        return $real;
    }

    public function mimeOf(string $file): ?string
    {
        $path = $this->pathOf($file);

        return $path === null ? null : (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
    }

    /**
     * Brings stored asset records to the current shape. Older records carried an absolute
     * `storage_path`; only its base name is kept, so the record can never point outside the store.
     *
     * @param array<string,mixed> $assets
     * @return array<string,mixed>
     */
    public static function normalize(array $assets): array
    {
        foreach ($assets as $id => $asset) {
            if (!is_array($asset) || !array_key_exists('storage_path', $asset)) {
                continue;
            }
            $legacy = basename((string) $asset['storage_path']);
            if (!isset($asset['file']) && self::isSafeFileName($legacy)) {
                $asset['file'] = $legacy;
            }
            unset($asset['storage_path']);
            $assets[$id] = $asset;
        }

        return $assets;
    }

    /**
     * Rejects asset records that try to name a server path, or a stored file that does not exist.
     *
     * @param array<string,mixed> $assets
     */
    public function assertValid(array $assets): void
    {
        DemoImages::assertValid($assets);
        foreach ($assets as $id => $asset) {
            if (!is_array($asset)) {
                continue;
            }
            if (array_key_exists('storage_path', $asset)) {
                throw new \InvalidArgumentException("Asset {$id} may not set a storage path.");
            }
            if (!array_key_exists('file', $asset)) {
                continue;
            }
            if ($this->pathOf((string) $asset['file']) === null) {
                throw new \InvalidArgumentException("Asset {$id} names a file that is not in the asset store.");
            }
        }
    }

    /**
     * Demo pictures are included from the bundled library.
     *
     * @param array<string,mixed> $assets
     * @return array<string,string> export path => file contents
     */
    public function export(array $assets): array
    {
        $files = DemoImages::export($assets);
        foreach (DemoImages::withoutDemo(self::normalize($assets)) as $id => $asset) {
            $path = $this->pathOf((string) ($asset['file'] ?? ''));
            if ($path === null) {
                throw new \RuntimeException("Invalid stored asset: {$id}");
            }
            $target = (string) ($asset['src'] ?? '');
            if (str_contains($target, '..') || str_starts_with($target, '/')) {
                throw new \RuntimeException("Unsafe asset target: {$target}");
            }
            $files[$target] = (string) file_get_contents($path);
        }
        ksort($files);

        return $files;
    }

    private function directory(): string
    {
        return rtrim($this->directory, DIRECTORY_SEPARATOR);
    }
}
