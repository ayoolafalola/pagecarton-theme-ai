<?php

declare(strict_types=1);

namespace PageCarton\Assets;

/**
 * The bundled demo photo library (public/assets/demo).
 *
 * A theme uses a demo photo through an asset record with a `demo` key naming one of these files,
 * instead of a `file` in the content-addressed store. Only names in LIBRARY are accepted, so a
 * record can never point anywhere else on disk.
 */
final class DemoImages
{
    /** File => label and the topics it suits. */
    public const LIBRARY = [
        'shop.jpg' => ['label' => 'Shop interior', 'tags' => ['ecommerce', 'retail']],
        'fashion.jpg' => ['label' => 'Clothing rail', 'tags' => ['ecommerce', 'fashion']],
        'watch.jpg' => ['label' => 'Smart watch', 'tags' => ['ecommerce', 'product']],
        'headphones.jpg' => ['label' => 'Headphones', 'tags' => ['ecommerce', 'product', 'landing']],
        'grocery.jpg' => ['label' => 'Fresh produce', 'tags' => ['ecommerce', 'food']],
        'coffee.jpg' => ['label' => 'Coffee cups', 'tags' => ['food', 'blog', 'lifestyle']],
        'food.jpg' => ['label' => 'Plated food', 'tags' => ['food', 'blog']],
        'restaurant.jpg' => ['label' => 'Restaurant', 'tags' => ['food', 'landing']],
        'lifestyle.jpg' => ['label' => 'Lifestyle', 'tags' => ['lifestyle', 'personal']],
        'interior.jpg' => ['label' => 'Living room', 'tags' => ['interior', 'lifestyle']],
        'architecture.jpg' => ['label' => 'Architecture', 'tags' => ['corporate', 'portfolio']],
        'office.jpg' => ['label' => 'Office corridor', 'tags' => ['corporate']],
        'meeting.jpg' => ['label' => 'Team meeting', 'tags' => ['corporate', 'team']],
        'presentation.jpg' => ['label' => 'Coworking', 'tags' => ['corporate', 'team']],
        'team.jpg' => ['label' => 'Team at work', 'tags' => ['corporate', 'team']],
        'analytics.jpg' => ['label' => 'Analytics dashboard', 'tags' => ['technology', 'landing']],
        'code.jpg' => ['label' => 'Code on a laptop', 'tags' => ['technology', 'personal']],
        'laptop.jpg' => ['label' => 'Typing on a laptop', 'tags' => ['technology', 'blog']],
        'workspace.jpg' => ['label' => 'Desk and notebook', 'tags' => ['blog', 'personal']],
        'camera.jpg' => ['label' => 'Cameras and prints', 'tags' => ['photography', 'personal']],
        'travel.jpg' => ['label' => 'Travel map', 'tags' => ['travel', 'blog']],
        'landscape.jpg' => ['label' => 'Green hills', 'tags' => ['travel', 'nature']],
        'mountains.jpg' => ['label' => 'Mountains above clouds', 'tags' => ['travel', 'nature']],
        'portrait-woman.jpg' => ['label' => 'Portrait (woman)', 'tags' => ['people', 'personal']],
        'portrait-man.jpg' => ['label' => 'Portrait (man)', 'tags' => ['people', 'personal']],
    ];

    public static function directory(): string
    {
        return dirname(__DIR__, 2) . '/public/assets/demo';
    }

    /** @return list<array{file:string,label:string,tags:list<string>,url:string}> */
    public static function list(): array
    {
        $list = [];
        foreach (self::LIBRARY as $file => $info) {
            $list[] = ['file' => $file, 'label' => $info['label'], 'tags' => $info['tags'], 'url' => '/assets/demo/' . $file];
        }

        return $list;
    }

    public static function has(string $file): bool
    {
        return isset(self::LIBRARY[$file]);
    }

    public static function path(string $file): ?string
    {
        if (!self::has($file)) {
            return null;
        }
        $path = self::directory() . '/' . $file;

        return is_file($path) ? $path : null;
    }

    /** Where a demo photo is written in an export, and what a theme's asset record must use as its src. */
    public static function exportPath(string $file): string
    {
        return 'assets/demo/' . $file;
    }

    /** @return array{type:string,demo:string,src:string,mime_type:string,alt:string} */
    public static function record(string $file, string $alt = ''): array
    {
        if (!self::has($file)) {
            throw new \InvalidArgumentException("Unknown demo picture: {$file}");
        }

        return ['type' => 'image', 'demo' => $file, 'src' => self::exportPath($file), 'mime_type' => 'image/jpeg', 'alt' => $alt !== '' ? $alt : self::LIBRARY[$file]['label']];
    }

    /** The demo file an asset record uses, or null when it is not a demo record. */
    public static function fileOf(mixed $asset): ?string
    {
        return is_array($asset) && isset($asset['demo']) && is_string($asset['demo']) ? $asset['demo'] : null;
    }

    /**
     * Rejects demo records that name an unknown photo, also name a stored file, or export elsewhere.
     *
     * @param array<string,mixed> $assets
     */
    public static function assertValid(array $assets): void
    {
        foreach ($assets as $id => $asset) {
            if (!is_array($asset) || !array_key_exists('demo', $asset)) {
                continue;
            }
            $file = $asset['demo'];
            if (!is_string($file) || !self::has($file)) {
                throw new \InvalidArgumentException("Asset {$id} names a demo picture that does not exist.");
            }
            if (array_key_exists('file', $asset) || array_key_exists('storage_path', $asset)) {
                throw new \InvalidArgumentException("Asset {$id} cannot be both a demo picture and a stored file.");
            }
            if (($asset['src'] ?? null) !== self::exportPath($file)) {
                throw new \InvalidArgumentException("Asset {$id} must use src " . self::exportPath($file) . '.');
            }
        }
    }

    /**
     * @param array<string,mixed> $assets
     * @return array<string,mixed> the records that are not demo pictures
     */
    public static function withoutDemo(array $assets): array
    {
        return array_filter($assets, fn($asset) => self::fileOf($asset) === null);
    }

    /**
     * Export files for the demo records among $assets.
     *
     * @param array<string,mixed> $assets
     * @return array<string,string> export path => contents
     */
    public static function export(array $assets): array
    {
        $files = [];
        foreach ($assets as $asset) {
            $file = self::fileOf($asset);
            if ($file !== null) {
                $files += self::files([$file]);
            }
        }

        return $files;
    }

    /**
     * Export files for demo photos named directly (for example, the sample photos in collection previews).
     *
     * @param iterable<string> $names
     * @return array<string,string>
     */
    public static function files(iterable $names): array
    {
        $files = [];
        foreach ($names as $name) {
            $path = self::path($name);
            if ($path === null) {
                throw new \RuntimeException("Demo picture is missing: {$name}");
            }
            $files[self::exportPath($name)] = (string) file_get_contents($path);
        }

        return $files;
    }
}
