<?php

declare(strict_types=1);

namespace PageCarton\Theme;

use InvalidArgumentException;
use PageCarton\Assets\AssetManager;

class ThemeState
{
    public array $theme;

    public array $site;

    public array $settings;

    public array $design;

    public array $navigation;

    public array $assets;

    public array $content;

    /** @var ThemePage[] */
    public array $pages;

    public function __construct(
        array $theme = [],
        array $site = [],
        array $settings = [],
        array $design = [],
        array $navigation = [],
        array $assets = [],
        array $content = [],
        array $pages = [],
    ) {
        $this->theme = $theme;
        $this->site = $site;
        $this->settings = $settings;
        $this->design = $design;
        $this->navigation = $navigation;
        $this->assets = $assets;
        $this->content = $content;
        $this->pages = $pages;
    }

    public static function fromArray(array $data): self
    {
        if (!isset($data['theme'])) {
            throw new InvalidArgumentException(
                'ThemeState must contain a theme definition.',
            );
        }

        $pages = [];

        foreach (($data['pages'] ?? []) as $page) {
            if ($page instanceof ThemePage) {
                $pages[] = $page;
                continue;
            }

            $pages[] = ThemePage::fromArray($page);
        }

        return new self(
            $data['theme'] ?? [],
            $data['site'] ?? [],
            $data['settings'] ?? [],
            $data['design'] ?? [],
            $data['navigation'] ?? [],
            AssetManager::normalize($data['assets'] ?? []),
            $data['content'] ?? [],
            $pages,
        );
    }

    public function toArray(): array
    {
        return [
            'theme' => $this->theme,
            'site' => $this->site,
            'settings' => $this->settings,
            'design' => $this->design,
            'navigation' => $this->navigation,
            'assets' => $this->assets,
            'content' => $this->content,
            'pages' => array_map(
                static fn(ThemePage $page) => $page->toArray(),
                $this->pages,
            ),
        ];
    }

    public function copy(): self
    {
        return self::fromArray($this->toArray());
    }

    public function toJson(int $flags = JSON_PRETTY_PRINT): string
    {
        $json = json_encode($this->toArray(), $flags);

        if ($json === false) {
            throw new \RuntimeException(
                'Unable to encode ThemeState as JSON: ' . json_last_error_msg(),
            );
        }

        return $json;
    }

    public function findPage(string $pageId): ?ThemePage
    {
        foreach ($this->pages as $page) {
            if ($page->id === $pageId) {
                return $page;
            }
        }

        return null;
    }

    public function findComponent(
        string $pageId,
        string $componentId,
    ): ?ThemeComponent {
        $page = $this->findPage($pageId);

        if (!$page) {
            return null;
        }

        foreach ($page->sections as $section) {
            if ($section->id === $componentId) {
                return $section;
            }
        }

        return null;
    }
}
