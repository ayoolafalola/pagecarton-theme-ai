<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

use PageCarton\Assets\AssetManager;
use PageCarton\Assets\DemoImages;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;

final class Html5Compiler
{
    private readonly EditorRenderer $renderer;

    public function __construct(
        private readonly ?AssetManager $assets = null,
        ?EditorRenderer $renderer = null,
        private readonly DesignCssRenderer $styles = new DesignCssRenderer(),
        private readonly InteractiveScriptRenderer $scripts = new InteractiveScriptRenderer(),
        private readonly HtmlFormatter $formatter = new HtmlFormatter(),
    ) {
        $this->renderer = $renderer ?? new EditorRenderer();
    }

    public function compile(ThemeState $theme): array
    {
        $portable = $theme->copy();
        // A standalone site links each asset by its exported src, never by the editor's preview URL.
        foreach ($portable->assets as &$asset) {
            if (is_array($asset)) {
                unset($asset['file'], $asset['demo']);
            }
        }
        unset($asset);
        $files = ['assets/css/style.css' => $this->styles->render($portable),'assets/js/script.js' => $this->scripts->render() . "\n"];
        $demo = [];
        foreach ($portable->pages as $page) {
            $html = $this->standaloneDocument($portable, $page);
            $files[$this->filename($page)] = $html;
            // Only the demo photos the pages show (collection samples and demo pictures) are bundled.
            preg_match_all('#assets/demo/([A-Za-z0-9_-]+\.jpg)#', $html, $matches);
            foreach ($matches[1] as $name) {
                if (DemoImages::has($name)) {
                    $demo[$name] = true;
                }
            }
        }
        $files = array_replace($files, DemoImages::files(array_keys($demo)), DemoImages::export($theme->assets));
        $stored = DemoImages::withoutDemo($theme->assets);
        if ($stored !== []) {
            if ($this->assets === null) {
                throw new \RuntimeException('An AssetManager is required to export HTML assets.');
            }
            $files = array_replace($files, $this->assets->export($stored));
        }
        ksort($files, SORT_STRING);
        return $files;
    }

    public function preview(ThemeState $theme, ThemePage|string $page, string $themeId): string
    {
        $resolved = is_string($page) ? $theme->findPage($page) : $page;
        if (!$resolved) {
            throw new \InvalidArgumentException('Page not found.');
        }
        $html = $this->clean($this->renderer->renderPage($theme, $resolved));
        foreach ($theme->pages as $target) {
            $route = (string) $target->path;
            $url = '/api/themes/' . rawurlencode($themeId) . '/html-preview/' . rawurlencode($target->id);
            $html = $this->replaceHref($html, $route, $url);
        }
        return $this->formatter->format($html);
    }

    public function writeZip(ThemeState $theme, string $filename): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($filename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Unable to create HTML ZIP: {$filename}");
        }
        try {
            foreach ($this->compile($theme) as $name => $content) {
                if (!$zip->addFromString($name, $content)) {
                    throw new \RuntimeException("Unable to add {$name} to HTML ZIP");
                }
                if (method_exists($zip, 'setMtimeName')) {
                    $zip->setMtimeName($name, 315532800);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function standaloneDocument(ThemeState $theme, ThemePage $page): string
    {
        $html = str_replace('src="/assets/demo/', 'src="assets/demo/', $this->clean($this->renderer->renderPage($theme, $page)));
        $html = preg_replace('#<style>.*?</style>#s', '<link rel="stylesheet" href="assets/css/style.css">', $html, 1) ?? $html;
        $html = preg_replace('#<script>.*?</script>#s', '<script src="assets/js/script.js"></script>', $html, 1) ?? $html;
        foreach ($theme->pages as $target) {
            $html = $this->replaceHref($html, (string) $target->path, $this->filename($target));
        }
        return $this->formatter->format($html);
    }

    private function clean(string $html): string
    {
        $html = preg_replace('/\sdata-pc-(?:id|type)="[^"]*"/', '', $html) ?? $html;
        return str_replace('Dynamic content will appear here when installed in PageCarton.', 'Add a short description for this item.', $html);
    }

    private function replaceHref(string $html, string $route, string $target): string
    {
        $quoted = preg_quote($route, '#');
        return preg_replace('#href=(["\'])' . $quoted . '(?:/)?\1#', 'href="' . $target . '"', $html) ?? $html;
    }

    private function filename(ThemePage $page): string
    {
        return $page->path === '/' ? 'index.html' : str_replace('/', '-', trim($page->path, '/')) . '.html';
    }
}
