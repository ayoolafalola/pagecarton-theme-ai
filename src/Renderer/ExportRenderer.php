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
        private readonly ?AssetManager $assets = null,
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
        if ($editor) {
            $theme = $this->withTrustedAssets($theme);
        }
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
        $script = $editor ? '<script>' . (new InteractiveScriptRenderer())->render() . '</script>' : '<script src="' . $prefix . 'assets/js/script.js"></script>';
        return "<!DOCTYPE html>\n<html lang=\"{$lang}\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>{$title} | {$site}</title>{$faviconTag}{$style}</head><body><header class=\"pc-header\"><div class=\"container\"><a href=\"/\" class=\"site-logo\">{$brand}</a><nav>{$nav}</nav></div></header><main>{$sections}</main><footer class=\"pc-footer\"><div class=\"container\"><div class=\"pc-footer-columns\">{$columns}</div>{$footerText}</div></footer>{$script}</body></html>";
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
        if ($editor && is_file((string) ($asset['storage_path'] ?? ''))) {
            return 'data:' . ($asset['mime_type'] ?? 'application/octet-stream') . ';base64,' . base64_encode((string) file_get_contents($asset['storage_path']));
        }
        return (string) ($asset['src'] ?? '');
    }

    /** Editor previews inline files from disk, so only paths inside the asset store may survive; everything else falls back to the asset's src. */
    private function withTrustedAssets(ThemeState $theme): ThemeState
    {
        $safe = $theme->copy();
        if ($this->assets !== null) {
            $safe->assets = $this->assets->trusted($safe->assets);
            return $safe;
        }
        foreach ($safe->assets as $id => $asset) {
            if (is_array($asset)) {
                unset($safe->assets[$id]['storage_path']);
            }
        }
        return $safe;
    }

    private function pageFilename(ThemePage $page): string
    {
        return $page->path === '/' ? 'index.html' : str_replace('/', '-', trim($page->path, '/')) . '.html';
    }
}
