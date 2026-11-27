<?php

declare(strict_types=1);

namespace PageCarton\Context;

final class PageCartonContextProvider
{
    public function __construct(private readonly string $directory = __DIR__ . '/../../context/pagecarton') {}

    public function select(string $componentType, array $props = []): array
    {
        $modules = ['core','validation'];
        if ($componentType === 'collection') {
            $modules = array_merge($modules, ['widgets','post-types'], !empty($props['pagination']) ? ['pagination'] : [], !empty($props['category']) ? ['pagesettings'] : []);
        }
        if (in_array($componentType, ['contact','form'], true)) {
            $modules[] = 'forms';
        }
        if (isset($props['asset']) || isset($props['image'])) {
            $modules[] = 'assets';
        }
        if (!empty($props['dependencies'])) {
            $modules[] = 'dependencies';
        }
        $out = [];
        foreach (array_unique($modules) as $module) {
            $path = $this->directory . '/' . $module . '.json';
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $out[$module] = $decoded;
        }
        return $out;
    }
}
