<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

use PageCarton\Assets\AssetManager;
use PageCarton\Assets\DemoImages;
use PageCarton\Renderer\DesignCssRenderer;
use PageCarton\Renderer\HtmlFormatter;
use PageCarton\Renderer\InteractiveScriptRenderer;
use PageCarton\Theme\ThemeState;

final class PageCartonCompiler
{
    public function __construct(
        private readonly PageCartonValidator $validator = new PageCartonValidator(),
        private readonly PageCartonAdapter $adapter = new PageCartonAdapter(),
        private readonly PageSettingsRules $pageSettings = new PageSettingsRules(),
        private readonly ?AssetManager $assets = null,
        private readonly DesignCssRenderer $styles = new DesignCssRenderer(),
        private readonly HtmlFormatter $html = new HtmlFormatter(),
        private readonly InteractiveScriptRenderer $scripts = new InteractiveScriptRenderer(),
    ) {}

    public function compile(ThemeState $theme): array
    {
        $this->validator->validate($theme)->throwIfInvalid();
        $files = [];
        foreach ($theme->pages as $page) {
            $files[$this->pageFilename($page->path)] = $this->html->format($this->adapter->renderPage($theme, $page));
        }
        $files['template.html'] = $this->html->format($this->adapter->renderTemplate($theme));
        $files['default-layout.html'] = $this->html->format($this->adapter->renderDefaultLayout($theme));
        $files['pagesettings'] = json_encode($this->pageSettings->build($theme->pages), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        $files['assets/css/style.css'] = $this->styles->render($theme);
        $files['assets/js/script.js'] = $this->scripts->render() . "\n";
        $viewer = $theme->settings['post_viewer'] ?? false;
        if ($viewer) {
            $files['post-viewer.html'] = $this->html->format($this->adapter->renderPostViewer($theme));
            foreach ((array) ($theme->settings['post_viewer_types'] ?? []) as $type) {
                (new PostTypeRegistry())->get((string) $type);
                $files['post-viewer-' . $type . '.html'] = $this->html->format($this->adapter->renderPostViewer($theme, (string) $type));
            }
        }
        $files = array_replace($files, DemoImages::export($theme->assets));
        $stored = DemoImages::withoutDemo($theme->assets);
        if ($stored !== []) {
            if ($this->assets === null) {
                throw new \RuntimeException('An AssetManager is required to export theme assets.');
            }
            $files = array_replace($files, $this->assets->export($stored));
        }
        ksort($files, SORT_STRING);
        $this->validator->validateFiles($files)->throwIfInvalid();
        return $files;
    }

    public function export(ThemeState $theme): array
    {
        $files = [];
        $binary = array_flip(array_map(fn($a) => (string) ($a['src'] ?? ''), $theme->assets));
        foreach ($this->compile($theme) as $name => $content) {
            $isBinary = isset($binary[$name]);
            $files[] = ['name' => $name,'kind' => $this->kind($name),'content_type' => $isBinary ? 'base64' : 'text','content' => $isBinary ? base64_encode($content) : $content];
        }
        return ['theme_name' => (string) $theme->theme['name'],'files' => $files];
    }

    public function write(ThemeState $theme, string $directory): array
    {
        $files = $this->compile($theme);
        foreach ($files as $name => $content) {
            $path = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException("Unable to create {$dir}");
            }
            if (file_put_contents($path, $content) === false) {
                throw new \RuntimeException("Unable to write {$path}");
            }
        }
        return array_keys($files);
    }

    public function writeZip(ThemeState $theme, string $filename): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($filename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Unable to create ZIP: {$filename}");
        }
        try {
            foreach ($this->compile($theme) as $name => $content) {
                if (!$zip->addFromString($name, $content)) {
                    throw new \RuntimeException("Unable to add {$name} to ZIP");
                }
                if (method_exists($zip, 'setMtimeName')) {
                    $zip->setMtimeName($name, 315532800);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function pageFilename(string $path): string
    {
        return $path === '/' ? 'index.html' : str_replace('/', '-', trim($path, '/')) . '.html';
    }

    private function kind(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        return match ($ext) {
            'html' => 'HTML','css' => 'CSS','js' => 'JS','json' => 'JSON',default => $name === 'pagesettings' ? 'JSON' : 'TEXT'
        };
    }
}
