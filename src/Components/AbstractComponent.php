<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Assets\AssetManager;
use PageCarton\Assets\DemoImages;
use PageCarton\Renderer\SliderMarkup;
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

    /**
     * Preview-only sample photos and titles: the section's own preview_photos / preview_titles
     * when set (library photos only), otherwise the given defaults.
     *
     * @param array<string,mixed> $props
     * @param list<string> $photos
     * @return array{photos:list<string>,titles:list<string>}
     */
    protected function samples(array $props, array $photos): array
    {
        $own = array_values(array_filter((array) ($props['preview_photos'] ?? []), fn($name) => is_string($name) && DemoImages::has($name)));
        $titles = array_values(array_filter((array) ($props['preview_titles'] ?? []), fn($title) => is_string($title) && trim($title) !== ''));

        return ['photos' => $own !== [] ? $own : $photos, 'titles' => $titles];
    }

    /** @param array{photos:list<string>,titles:list<string>} $samples */
    protected function samplePhoto(array $samples, int $index, string $alt): string
    {
        return '<img class="pc-card-cover" src="/assets/demo/' . $this->e($samples['photos'][$index % count($samples['photos'])]) . '" alt="' . $this->e($alt) . '">';
    }

    /** @param array{photos:list<string>,titles:list<string>} $samples */
    protected function sampleTitle(array $samples, int $index, string $fallback): string
    {
        return $samples['titles'] !== [] ? $samples['titles'][$index % count($samples['titles'])] : $fallback;
    }

    /**
     * The section's main button and optional second button, side by side.
     *
     * @param array<string,mixed> $props
     */
    protected function actions(array $props): string
    {
        $html = '';
        foreach (['button' => 'pc-button', 'secondary_button' => 'pc-button pc-button-secondary'] as $key => $class) {
            $button = is_array($props[$key] ?? null) ? $props[$key] : [];
            $text = trim((string) ($button['text'] ?? ''));
            if ($text !== '') {
                $html .= '<a class="' . $class . '" href="' . $this->e(CollectionCard::href((string) ($button['url'] ?? '#'))) . '">' . $this->e($text) . '</a>';
            }
        }

        return $html !== '' ? '<div class="pc-actions">' . $html . '</div>' : '';
    }

    protected function icon(mixed $name): string
    {
        $icons = ['star' => '★','check' => '✓','bolt' => '⚡','heart' => '♥','arrow' => '→','shield' => '◆'];
        $key = (string) $name;
        return isset($icons[$key]) ? '<span class="pc-section-icon" aria-hidden="true">' . $icons[$key] . '</span>' : '';
    }

    /** @param array<string,mixed> $props */
    protected function interactive(string $display, string $track, array $props = []): string
    {
        return SliderMarkup::wrap($display, $track, $props, trim((string) ($props['heading'] ?? '')));
    }

    /** @param string|null $image an image reference that replaces the section's own background image */
    protected function section(ThemeComponent $c, string $body, bool $editor, ?ThemeState $theme = null, ?string $image = null): string
    {
        $variant = $c->variant ? ' pc-' . $this->e($c->variant) : '';
        // The id lets buttons link to a section on the same page (href="#section-id").
        $attrs = ' id="' . $this->e($c->id) . '"' . ($editor ? ' data-pc-id="' . $this->e($c->id) . '" data-pc-type="' . $this->e($c->type) . '"' : ' data-pc-section-name="' . $this->e($c->id) . '"');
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
