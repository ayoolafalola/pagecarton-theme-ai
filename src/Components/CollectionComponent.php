<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class CollectionComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'collection';
    }

    public function schema(): array
    {
        return ['required' => ['post_type'],'properties' => ['heading' => 'string','post_type' => 'string','style' => 'string','style_label' => 'string','content_label' => 'string','display' => 'string','show_image' => 'boolean','columns' => 'integer','pagination' => 'boolean','page_size' => 'integer','category' => 'array','autoplay' => 'boolean','interval' => 'integer']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $postType = (string) ($p['post_type'] ?? 'service');
        $type = str_replace(['-','_'], ' ', $postType);
        $style = (new CollectionStyleRegistry())->resolve($p, $postType);
        $columns = max(1, min(4, (int) ($p['columns'] ?? 3)));
        $display = $style['mode'];
        $showImage = array_key_exists('show_image', $p) ? !empty($p['show_image']) : $style['image'];
        $photos = ['slideshow' => 'lifestyle.jpg','product' => 'shop.jpg','team-member' => 'team.jpg','testimonial' => 'team.jpg','portfolio' => 'architecture.jpg','gallery-item' => 'lifestyle.jpg'];
        $fallback = ['architecture.jpg','team.jpg','shop.jpg','lifestyle.jpg'];
        $items = '';
        for ($i = 1;$i <= max($columns, 4);$i++) {
            $photo = $photos[$postType] ?? $fallback[($i - 1) % count($fallback)];
            $image = $showImage ? '<img class="pc-card-cover" src="/assets/demo/' . $this->e($photo) . '" alt="Sample ' . $this->e($type) . ' image">' : '';
            $meta = in_array($postType, ['product','pricing'], true) ? '<strong class="pc-price">₦' . number_format($i * 12500) . '</strong>' : ($postType === 'metric' ? '<strong class="pc-metric">' . ($i * 25) . '+</strong>' : (in_array($postType, ['testimonial','team-member'], true) ? '<small class="pc-byline">Sample name · Position</small>' : ''));
            $items .= '<article class="pc-card">' . $image . '<h3>Sample ' . $this->e(ucwords($type)) . ' ' . $i . '</h3>' . $meta . '<p>Add a useful description for this item.</p></article>';
        }
        $heading = trim((string) ($p['heading'] ?? ''));
        $styleLabel = trim((string) ($p['style_label'] ?? ''));
        $contentLabel = trim((string) ($p['content_label'] ?? ''));
        $eyebrow = $styleLabel !== '' ? '<span class="pc-eyebrow">' . $this->e($styleLabel) . '</span>' : '';
        $title = $heading !== '' ? '<h2>' . $this->e($heading) . '</h2>' : '';
        $badge = $contentLabel !== '' ? '<span class="pc-dynamic-badge">' . $this->e($contentLabel) . '</span>' : '';
        $collectionHeading = ($eyebrow . $title . $badge) !== '' ? '<div class="pc-collection-heading"><div>' . $eyebrow . $title . '</div>' . $badge . '</div>' : '';
        $track = '<div class="pc-grid pc-collection-' . $display . ' pc-columns-' . $columns . ' ' . $this->e($style['class']) . '" data-pc-track>' . $items . '</div>';
        return $this->section($c, $collectionHeading . $this->interactive($display, $track, $p), true);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $columns = max(1, (int) ($p['columns'] ?? 3));
        $items = '';
        for ($i = 0;$i < $columns;$i++) {
            $items .= '<article class="pc-card"><h3>Collection item</h3></article>';
        }
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? '') . '</h2><div class="pc-grid pc-columns-' . $columns . '">' . $items . '</div>', false);
    }
}
