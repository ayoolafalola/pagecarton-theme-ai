<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

use PageCarton\Assets\AssetManager;
use PageCarton\Components\ComponentRegistry;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;

final class ExportRenderer
{
    public function __construct(
        private readonly ComponentRegistry $components = new ComponentRegistry(),
        private readonly DesignCssRenderer $styles = new DesignCssRenderer(),
    ) {}

    public function render(ThemeState $theme): array
    {
        $files = [];
        foreach ($theme->pages as $page) {
            $files[$this->pageFilename($page)] = $this->renderPage($theme, $page);
        }
        return $files;
    }

    public function renderPage(ThemeState $theme, ThemePage $page): string
    {
        return $this->document($theme, $page, false);
    }

    public function document(ThemeState $theme, ThemePage $page, bool $editor): string
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $sections = '';
        foreach ($page->sections as $c) {
            $r = $this->components->get($c->type);
            $sections .= $editor ? $r->renderEditor($c, $theme) : $r->renderExport($c, $theme);
        }
        $nav = '';
        foreach ($theme->navigation as $item) {
            $nav .= '<a href="' . $e($item['path'] ?? '#') . '">' . $e($item['label'] ?? '') . '</a>';
        }
        $depth = $page->path === '/' ? 0 : count(array_filter(explode('/', trim($page->path, '/'))));
        $prefix = str_repeat('../', $depth);
        $lang = $e($theme->site['language'] ?? 'en');
        $site = $e($theme->site['name'] ?? '');
        $title = $e($page->title);
        $style = $editor ? '<style>' . $this->styles->render($theme) . '</style>' : '<link rel="stylesheet" href="' . $prefix . 'assets/css/style.css">';
        $logo = $this->asset((string) ($theme->design['brand']['logo'] ?? ''), $theme, $editor);
        $brand = $logo !== '' ? '<img src="' . $e($logo) . '" alt="' . $site . '">' : $site;
        $favicon = $this->asset((string) ($theme->design['brand']['favicon'] ?? ''), $theme, $editor);
        $faviconTag = $favicon !== '' ? '<link rel="icon" href="' . $e($favicon) . '">' : '';
        $footer = $theme->settings['footer'] ?? [];
        $footerText = $e($footer['text'] ?? ('© ' . $site));
        $columns = '';
        foreach ($footer['columns'] ?? [] as $column) {
            $columns .= '<div><h3>' . $e($column['title'] ?? '') . '</h3><p>' . $e($column['content'] ?? '') . '</p></div>';
        }
        $headerClass = NavigationStyle::headerClass($theme->design);
        $toggle = NavigationStyle::toggle();
        $button = NavigationStyle::button($theme->design, fn(string $url) => $url);
        $shop = NavigationStyle::shopIcons($theme->settings, fn(string $url) => $url);
        $script = $editor ? '<script>' . (new InteractiveScriptRenderer())->render() . '</script>' : '<script src="' . $prefix . 'assets/js/script.js"></script>';
        return "<!DOCTYPE html>\n<html lang=\"{$lang}\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>{$title} | {$site}</title>{$faviconTag}{$style}</head><body><header class=\"{$headerClass}\"><div class=\"container\"><a href=\"/\" class=\"site-logo\">{$brand}</a>{$toggle}<nav>{$nav}</nav>{$button}{$shop}</div></header><main>{$sections}</main><footer class=\"pc-footer\"><div class=\"container\"><div class=\"pc-footer-columns\">{$columns}</div>{$footerText}</div></footer>{$script}</body></html>";
    }

    private function asset(string $reference, ThemeState $theme, bool $editor): string
    {
        $id = str_starts_with($reference, 'asset:') ? substr($reference, 6) : $reference;
        if ($id === '') {
            return '';
        }
        $asset = $theme->assets[$id] ?? null;
        if (!is_array($asset)) {
            return $reference;
        }
        $preview = $editor ? AssetManager::previewUrl($asset) : null;
        if ($preview !== null) {
            return $preview;
        }
        return (string) ($asset['src'] ?? '');
    }

    private function pageFilename(ThemePage $page): string
    {
        return $page->path === '/' ? 'index.html' : str_replace('/', '-', trim($page->path, '/')) . '.html';
    }
}
