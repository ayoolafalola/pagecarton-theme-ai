<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

use PageCarton\Assets\AssetManager;
use PageCarton\Components\ComponentRegistry;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;

final class EditorRenderer
{
    private ExportRenderer $renderer;

    public function __construct(?ComponentRegistry $components = null, ?AssetManager $assets = null)
    {
        $this->renderer = new ExportRenderer($components ?? new ComponentRegistry(), assets: $assets);
    }

    public function renderPage(ThemeState $theme, ThemePage|string $page): string
    {
        $resolved = is_string($page) ? $theme->findPage($page) : $page;
        if (!$resolved) {
            throw new \InvalidArgumentException('Page not found.');
        }
        return $this->renderer->document($theme, $resolved, true);
    }
}
