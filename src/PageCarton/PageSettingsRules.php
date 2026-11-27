<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class PageSettingsRules
{
    public function build(array $pages): array
    {
        $out = [];
        foreach ($pages as $page) {
            $entry = ['title' => $page->title];
            if ($page->description !== '') {
                $entry['description'] = $page->description;
            }
            $options = $page->settings['page_options'] ?? [];
            foreach ($page->sections as $section) {
                if ($section->type === 'collection' && !empty($section->props['category']['dynamic'])) {
                    $options[] = 'module';
                }
            }
            if ($options) {
                $entry['page_options'] = array_values(array_unique($options));
            }
            $out[$page->path] = $entry;
            if (in_array('module', $options, true) && !isset($out[$page->path . '/category'])) {
                $out[$page->path . '/category'] = ['title' => '','page_options' => ['module']];
            }
        }
        ksort($out);
        return $out;
    }

    public function isValid(array $settings): bool
    {
        foreach ($settings as $route => $value) {
            if (!is_string($route) || !str_starts_with($route, '/') || !is_array($value) || !isset($value['title']) || (isset($value['page_options']) && !is_array($value['page_options']))) {
                return false;
            }
        }
        return true;
    }
}
