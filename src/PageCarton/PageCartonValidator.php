<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;
use PageCarton\Validation\ValidationResult;

final class PageCartonValidator
{
    public function __construct(
        private readonly WidgetRegistry $widgets = new WidgetRegistry(),
        private readonly PostTypeRegistry $postTypes = new PostTypeRegistry(),
        private readonly CollectionStyleRegistry $collectionStyles = new CollectionStyleRegistry(),
        private readonly DependencyRegistry $dependencies = new DependencyRegistry(),
        private readonly TemplateRules $templates = new TemplateRules(),
        private readonly PageSettingsRules $pageSettings = new PageSettingsRules(),
        private readonly ThemeValidator $themes = new ThemeValidator(),
    ) {}

    public function validate(ThemeState $theme): ValidationResult
    {
        $r = $this->themes->validate($theme);
        foreach ($theme->pages as $pi => $page) {
            foreach ($page->sections as $si => $c) {
                if ($c->type !== 'collection') {
                    continue;
                }
                $base = "pages.{$pi}.sections.{$si}";
                $type = (string) ($c->props['post_type'] ?? '');
                if (!$this->postTypes->has($type)) {
                    $r->add("{$base}.props.post_type", 'is not registered', 'INVALID_POST_TYPE');
                }
                if (isset($c->props['style'])) {
                    try {
                        $this->collectionStyles->get((string) $c->props['style']);
                    } catch (\Throwable) {
                        $r->add("{$base}.props.style", 'is not registered', 'INVALID_COLLECTION_STYLE');
                    }
                }
                if ((int) ($c->props['columns'] ?? 0) < 1) {
                    $r->add("{$base}.props.columns", 'must provide enough preview items', 'MISSING_ADD_A_NEW_POST');
                }
                if (!empty($c->props['pagination']) && (int) ($c->props['page_size'] ?? 0) < 1) {
                    $r->add("{$base}.props.page_size", 'must be positive when pagination is enabled', 'INVALID_PAGINATION');
                }
            }
        }
        $selected = $theme->settings['dependencies'] ?? [];
        foreach ($selected as $i => $dep) {
            if (!$this->dependencies->has((string) $dep)) {
                $r->add("settings.dependencies.{$i}", 'is not registered', 'MISSING_REQUIRED_DEPENDENCY');
            }
        }
        if (in_array('swiper', $selected, true) && in_array('owlcarousel', $selected, true)) {
            $r->add('settings.dependencies', 'contains conflicting carousel implementations', 'MISSING_REQUIRED_DEPENDENCY');
        }
        foreach ($theme->assets as $id => $asset) {
            if (!isset($asset['src']) || str_contains((string) $asset['src'], '..')) {
                $r->add("assets.{$id}.src", 'is missing or unsafe', 'INVALID_ASSET_REFERENCE');
            }
        }
        return $r;
    }

    public function validateFiles(array $files): ValidationResult
    {
        $r = ValidationResult::valid();
        foreach ($files as $name => $content) {
            if (!$this->safePath((string) $name)) {
                $r->add((string) $name, 'is unsafe', 'UNSAFE_FILE_PATH');
            }
            if (str_ends_with((string) $name, '.html') && str_contains((string) $name, '/')) {
                $r->add((string) $name, 'HTML theme pages must be root-level files', 'NESTED_HTML_PAGE');
            }
            if (!is_string($content)) {
                continue;
            }
            if (preg_match('/<\?(?:php|=)/i', $content)) {
                $r->add((string) $name, 'contains server-side PHP', 'INVALID_HTML');
            }
            if (str_ends_with((string) $name, '.html')) {
                $this->validateHtml((string) $name, $content, $r);
            }
        }
        $template = (string) ($files['template.html'] ?? '');
        if ($template === '' || !$this->templates->hasContentAnchor($template)) {
            $r->add('template.html', 'must contain exactly one PageCarton content anchor', 'MISSING_TEMPLATE_ANCHOR');
        } elseif (!$this->templates->hasEmptyContentAnchor($template)) {
            $r->add('template.html', 'data-pc-all-sections anchor must be an empty section', 'NONEMPTY_TEMPLATE_ANCHOR');
        }
        $templateCount = count($this->templates->rootEditableSections($template));
        $largestPage = 0;
        foreach ($files as $name => $content) {
            if (!str_ends_with((string) $name, '.html') || !is_string($content)) {
                continue;
            }
            $rootCount = count($this->templates->rootEditableSections($content));
            if ($name !== 'template.html') {
                $largestPage = max($largestPage, $rootCount);
            }
            if ($this->templates->hasNestedEditableSections($content)) {
                $r->add((string) $name, 'contains an editable section outside the body root', 'NESTED_EDITABLE_SECTION');
            }
            if (!$this->templates->hasCompatibleRootOrder($content)) {
                $r->add((string) $name, 'must keep header, editable sections, and footer in compatible body-root order', 'INCOMPATIBLE_BODY_SCHEMATIC');
            }
        }
        if ($templateCount < $largestPage) {
            $r->add('template.html', 'must contain at least as many root editable sections as every other HTML page', 'INSUFFICIENT_TEMPLATE_SECTIONS');
        }
        if (isset($files['pagesettings'])) {
            $decoded = json_decode($files['pagesettings'], true);
            if (!is_array($decoded) || !$this->pageSettings->isValid($decoded)) {
                $r->add('pagesettings', 'is invalid', 'INVALID_PAGESETTINGS');
            }
        }
        return $r;
    }

    private function validateHtml(string $name, string $html, ValidationResult $r): void
    {
        if (preg_match('/<nav\b[^>]*\bdata-pc-menu-ignore=(?:"1"|\'1\')[^>]*>(?:(?!<\/nav>).)*<widget\b/s', $html)) {
            $r->add($name, 'data-pc-menu-ignore cannot be used on navigation containing widgets', 'IGNORED_MENU_WIDGET');
        }
        if (preg_match('/(?<!\{)\{\{[^\{].*?\}\}(?!\})/s', $html)) {
            $r->add($name, 'contains a malformed PageCarton variable', 'INVALID_VARIABLE_SYNTAX');
        }
        preg_match_all('/\{\{\{([^}]+)\}\}\}/', $html, $all, PREG_OFFSET_CAPTURE);
        foreach ($all[1] as [$variable,$offset]) {
            if (str_contains($variable, '.')) {
                $r->add($name, "variable {$variable} uses dot notation", 'DOT_NOTATION_VARIABLE');
                continue;
            }
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $variable)) {
                $r->add($name, "variable {$variable} has invalid syntax", 'INVALID_VARIABLE_SYNTAX');
                continue;
            }
            $before = substr($html, 0, $offset);
            if (substr_count($before, '<widget>') <= substr_count($before, '</widget>')) {
                $r->add($name, "variable {$variable} is outside a widget", 'VARIABLE_OUTSIDE_WIDGET');
                continue;
            }
            $fragment = substr($html, (int) strrpos($before, '<widget>'));
            if (!preg_match('/<script type="application\/json">(.*?)<\/script>/s', $fragment, $match)) {
                continue;
            }
            $params = json_decode($match[1], true);
            $class = (string) ($params['class'] ?? '');
            if (!$this->widgets->has($class)) {
                $r->add($name, "unknown widget {$class}", 'UNKNOWN_WIDGET');
                continue;
            }
            if (!$this->widgets->variableAllowed($class, $variable)) {
                $r->add($name, "unknown {$class} variable {$variable}", 'UNKNOWN_WIDGET_VARIABLE');
            }
        }
        preg_match_all('/<widget><script type="application\/json">(.*?)<\/script>(.*?)<\/widget>/s', $html, $matches, PREG_SET_ORDER);
        foreach ($matches as $widget) {
            $this->validateWidget($name, $widget[1], $widget[2], $r);
        }
        preg_match_all('/<section\b([^>]*)>(.*?)<\/section>/s', $html, $sections, PREG_SET_ORDER);
        foreach ($sections as $section) {
            if (str_contains($section[2], '<widget>') && !preg_match('/\bdata-pc-section-name=(?:"[^"]+"|\'[^\']+\')/', $section[1])) {
                $r->add($name, 'widget section is missing data-pc-section-name', 'MISSING_SECTION_NAME');
            }
        }
    }

    private function validateWidget(string $name, string $json, string $body, ValidationResult $r): void
    {
        $params = json_decode($json, true);
        if (!is_array($params)) {
            $r->add($name, 'widget JSON is malformed', 'INVALID_WIDGET_PARAMETER');
            return;
        }
        $class = (string) ($params['class'] ?? '');
        if ($class === '') {
            $r->add($name, 'widget class is missing', 'MISSING_WIDGET_CLASS');
            return;
        }
        if (!$this->widgets->has($class)) {
            $r->add($name, "unknown widget {$class}", 'UNKNOWN_WIDGET');
            return;
        }
        $definition = $this->widgets->get($class);
        foreach ($definition['required'] as $required) {
            if (!array_key_exists($required, $params)) {
                $r->add($name, "widget parameter {$required} is required", $required === 'add_a_new_post' ? 'MISSING_ADD_A_NEW_POST' : 'INVALID_WIDGET_PARAMETER');
            }
        }
        foreach (array_keys($params) as $parameter) {
            if (!$this->widgets->parameterAllowed($class, $parameter)) {
                $r->add($name, "widget parameter {$parameter} is not registered", 'INVALID_WIDGET_PARAMETER');
            }
        }
    }

    private function safePath(string $path): bool
    {
        return $path !== '' && !str_starts_with($path, '/') && !str_contains($path, '..') && !str_contains($path, "\0") && preg_match('#^[A-Za-z0-9._/-]+$#', $path) === 1;
    }
}
