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
        return ['required' => ['heading'],'properties' => ['heading' => 'string','columns' => 'integer','page_size' => 'integer','show_image' => 'boolean','show_price' => 'boolean','button_text' => 'string','display' => 'string','autoplay' => 'boolean','interval' => 'integer','preview_photos' => 'array','preview_titles' => 'array']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $columns = max(2, min(4, (int) ($p['columns'] ?? 3)));
        $display = in_array($p['display'] ?? '', ['grid','cards','carousel','slideshow'], true) ? $p['display'] : 'grid';
        // Preview-only sample products: the installed PageCarton site shows its real products.
        $samples = $this->samples($p, ['watch.jpg', 'headphones.jpg', 'fashion.jpg', 'shop.jpg']);
        $showImage = !array_key_exists('show_image', $p) || !empty($p['show_image']);
        $items = '';
        $showPrice = !array_key_exists('show_price', $p) || !empty($p['show_price']);
        for ($i = 0;$i < max($columns, 4);$i++) {
            $title = $this->sampleTitle($samples, $i, 'Sample Product ' . ($i + 1));
            $fields = ['title' => $title, 'text' => 'A short product summary appears here.', 'link' => '#', 'image' => '/assets/demo/' . $samples['photos'][$i % count($samples['photos'])], 'meta' => '₦' . number_format(($i + 1) * 12500)] + CollectionComponent::sampleSale($i);
            if (!$showPrice) {
                unset($fields['meta'], $fields['old_price'], $fields['savings']);
            }
            $items .= CollectionCard::render('product', $fields, $showImage, $display);
        }
        $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . '" data-pc-track>' . $items . '</div>';
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? 'Shop Products') . '</h2>' . $this->interactive($display, $track, $p), true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, '<h2>' . $this->e($c->props['heading'] ?? 'Shop Products') . '</h2>', false, $t);
    }
}
