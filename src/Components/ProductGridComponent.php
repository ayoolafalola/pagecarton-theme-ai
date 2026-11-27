<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class ProductGridComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'product-grid';
    }

    public function schema(): array
    {
        return ['required' => ['heading'],'properties' => ['heading' => 'string','columns' => 'integer','page_size' => 'integer','show_image' => 'boolean','show_price' => 'boolean','button_text' => 'string','display' => 'string','autoplay' => 'boolean','interval' => 'integer']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $columns = max(2, min(4, (int) ($p['columns'] ?? 3)));
        $display = in_array($p['display'] ?? '', ['grid','cards','carousel','slideshow'], true) ? $p['display'] : 'grid';
        $items = '';
        for ($i = 1;$i <= max($columns, 4);$i++) {
            $items .= '<article class="pc-card pc-product-card"><div class="pc-card-image">Product image</div><h3>Sample Product ' . $i . '</h3><strong class="pc-price">₦' . number_format($i * 12500) . '</strong><a class="pc-button" href="#">' . $this->e($p['button_text'] ?? 'View product') . '</a></article>';
        }
        $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . '" data-pc-track>' . $items . '</div>';
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? 'Shop Products') . '</h2>' . $this->interactive($display, $track, $p), true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, '<h2>' . $this->e($c->props['heading'] ?? 'Shop Products') . '</h2>', false, $t);
    }
}
