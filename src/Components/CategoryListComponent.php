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
        return ['required' => ['heading'],'properties' => ['heading' => 'string','columns' => 'integer','page_size' => 'integer','show_image' => 'boolean','image_width' => 'integer','image_height' => 'integer']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $columns = max(2, min(4, (int) ($p['columns'] ?? 3)));
        $items = '';
        for ($i = 1;$i <= $columns;$i++) {
            $items .= '<article class="pc-card"><div class="pc-card-image">Category image</div><h3>Sample Category ' . $i . '</h3><p>Browse products and posts in this category.</p></article>';
        }
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? 'Browse Categories') . '</h2><div class="pc-grid pc-columns-' . $columns . '">' . $items . '</div>', true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, '<h2>' . $this->e($c->props['heading'] ?? 'Browse Categories') . '</h2>', false, $t);
    }
}
