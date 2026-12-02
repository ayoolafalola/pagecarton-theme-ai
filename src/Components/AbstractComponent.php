<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Assets\AssetManager;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

abstract class AbstractComponent implements ComponentInterface
{
    protected function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function props(ThemeComponent $component, ThemeState $theme): array
    {
        return $component->contentRef !== null && isset($theme->content[$component->contentRef])
            ? array_replace_recursive($component->props, $theme->content[$component->contentRef])
            : $component->props;
    }

    protected function asset(string $reference, ThemeState $theme, bool $editor): string
    {
        $id = str_starts_with($reference, 'asset:') ? substr($reference, 6) : $reference;
        $asset = $theme->assets[$id] ?? null;
        if (!is_array($asset)) {
            return $reference;
        }
        $preview = $editor ? AssetManager::previewUrl($asset) : null;
        if ($preview !== null) {
            return $preview;
        }
        return (string) ($asset['src'] ?? '');
    }

    protected function icon(mixed $name): string
    {
        $icons = ['star' => '★','check' => '✓','bolt' => '⚡','heart' => '♥','arrow' => '→','shield' => '◆'];
        $key = (string) $name;
        return isset($icons[$key]) ? '<span class="pc-section-icon" aria-hidden="true">' . $icons[$key] . '</span>' : '';
    }

    protected function interactive(string $display, string $track, array $props = []): string
    {
        if (!in_array($display, ['carousel','slideshow'], true)) {
            return $track;
        }
        $autoplay = !array_key_exists('autoplay', $props) || !empty($props['autoplay']);
        $interval = max(2000, (int) ($props['interval'] ?? 5000));
        return '<div class="pc-interactive" data-pc-interactive="' . $display . '" data-pc-autoplay="' . ($autoplay ? 'true' : 'false') . '" data-pc-interval="' . $interval . '" tabindex="0"><div class="pc-slider-controls"><button type="button" data-pc-previous aria-label="Previous">←</button><button type="button" data-pc-next aria-label="Next">→</button></div>' . $track . '<div class="pc-slider-dots" data-pc-dots></div></div>';
    }

    /** @param string|null $image an image reference that replaces the section's own background image */
    protected function section(ThemeComponent $c, string $body, bool $editor, ?ThemeState $theme = null, ?string $image = null): string
    {
        $variant = $c->variant ? ' pc-' . $this->e($c->variant) : '';
        $attrs = $editor ? ' data-pc-id="' . $this->e($c->id) . '" data-pc-type="' . $this->e($c->type) . '"' : ' data-pc-section-name="' . $this->e($c->id) . '"';
        $style = (array) ($c->props['_style'] ?? []);
        $layout = (array) ($c->props['_layout'] ?? []);
        $requestedWidth = (int) ($layout['columns'] ?? 12);
        $width = in_array($requestedWidth, [4,6,8,12], true) ? $requestedWidth : 12;
        $variant .= ' pc-col-' . $width;
        $alignment = in_array($style['alignment'] ?? '', ['left','center','right'], true) ? $style['alignment'] : 'left';
        $spacing = in_array($style['spacing'] ?? '', ['compact','standard','spacious'], true) ? $style['spacing'] : 'standard';
        $background = preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', (string) ($style['background'] ?? '')) ? (string) $style['background'] : '';
        $imageReference = $image ?? (string) ($style['background_image'] ?? '');
        $backgroundImage = $theme && $imageReference !== '' ? $this->asset($imageReference, $theme, $editor) : '';
        $shade = $c->variant === 'image-background' ? '#0f172acc,#0f172a66' : '#0003,#0003';
        $attrs .= ' data-spacing="' . $spacing . '" style="--pc-align:' . $alignment . ($background !== '' ? ';--pc-section-bg:' . $this->e($background) : '') . ($backgroundImage !== '' ? ';background-image:linear-gradient(' . $shade . '),url(\'' . $this->e($backgroundImage) . '\');background-size:cover;background-position:center' : '') . '"';
        return '<section' . $attrs . ' class="pc-section pc-' . $this->e($c->type) . $variant . '"><div class="container">' . $body . '</div></section>' . "\n";
    }
}
