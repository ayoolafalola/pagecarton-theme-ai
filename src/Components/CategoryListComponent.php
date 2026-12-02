<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class CategoryListComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'category-list';
    }

    public function schema(): array
    {
        return ['required' => ['heading'],'properties' => ['heading' => 'string','columns' => 'integer','page_size' => 'integer','show_image' => 'boolean','image_width' => 'integer','image_height' => 'integer','preview_photos' => 'array','preview_titles' => 'array']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $columns = max(2, min(4, (int) ($p['columns'] ?? 3)));
        // Preview-only sample categories: the installed PageCarton site shows its real categories.
        $samples = $this->samples($p, ['fashion.jpg', 'headphones.jpg', 'interior.jpg', 'grocery.jpg']);
        $showImage = !array_key_exists('show_image', $p) || !empty($p['show_image']);
        $items = '';
        for ($i = 1;$i <= $columns;$i++) {
            $title = $this->sampleTitle($samples, $i - 1, 'Sample Category ' . $i);
            $image = $showImage ? $this->samplePhoto($samples, $i - 1, $title) : '';
            $items .= '<article class="pc-card">' . $image . '<h3>' . $this->e($title) . '</h3><p>Browse products and posts in this category.</p></article>';
        }
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? 'Browse Categories') . '</h2><div class="pc-grid pc-columns-' . $columns . '">' . $items . '</div>', true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, '<h2>' . $this->e($c->props['heading'] ?? 'Browse Categories') . '</h2>', false, $t);
    }
}
