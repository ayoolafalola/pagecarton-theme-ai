<?php

declare(strict_types=1);

namespace PageCarton\Validation;

use PageCarton\Components\ComponentRegistry;
use PageCarton\Theme\ThemeState;

final class ThemeValidator
{
    public function __construct(private readonly ComponentRegistry $components = new ComponentRegistry()) {}

    public function validate(ThemeState $theme): ValidationResult
    {
        $r = ValidationResult::valid();
        if (empty($theme->theme['name'])) {
            $r->add('theme.name', 'is required');
        }
        if (empty($theme->site['name'])) {
            $r->add('site.name', 'is required');
        }
        $customCss = (string) ($theme->design['custom_css'] ?? '');
        if (strlen($customCss) > 20000 || preg_match('/<|@import|expression\s*\(|javascript\s*:/i', $customCss)) {
            $r->add('design.custom_css', 'contains unsupported or unsafe content');
        }
        $pageIds = [];
        $paths = [];
        $componentIds = [];
        foreach ($theme->pages as $pi => $page) {
            $base = "pages.{$pi}";
            if (isset($pageIds[$page->id])) {
                $r->add("{$base}.id", 'must be unique');
            }
            $pageIds[$page->id] = true;
            if (isset($paths[$page->path])) {
                $r->add("{$base}.path", 'must be unique');
            }
            $paths[$page->path] = true;
            if (!str_starts_with($page->path, '/')) {
                $r->add("{$base}.path", 'must start with /');
            }
            foreach ($page->sections as $si => $c) {
                $cb = "{$base}.sections.{$si}";
                if (isset($componentIds[$c->id])) {
                    $r->add("{$cb}.id", 'must be globally unique');
                }
                $componentIds[$c->id] = true;
                if (!$this->components->has($c->type)) {
                    $r->add("{$cb}.type", 'is not registered');
                    continue;
                }
                $schema = $this->components->get($c->type)->schema();
                $props = $c->contentRef !== null && isset($theme->content[$c->contentRef]) ? array_replace_recursive($c->props, $theme->content[$c->contentRef]) : $c->props;
                foreach ($schema['required'] ?? [] as $required) {
                    if (!array_key_exists($required, $props)) {
                        $r->add("{$cb}.props.{$required}", 'is required');
                    }
                }
            }
        }
        foreach ($theme->navigation as $i => $item) {
            if (empty($item['label'])) {
                $r->add("navigation.{$i}.label", 'is required');
            }
            if (!isset($item['path'])) {
                $r->add("navigation.{$i}.path", 'is required');
            }
        }
        return $r;
    }
}
