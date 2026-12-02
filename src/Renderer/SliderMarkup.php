<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

/**
 * The wrapper and controls around a carousel or slideshow track: previous/next arrows, slide dots
 * and a pause button when it plays by itself. InteractiveScriptRenderer brings it to life; without
 * script the track is still a scrollable row (carousel) or shows its first slide (slideshow).
 */
final class SliderMarkup
{
    private const PREVIOUS = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    private const NEXT = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 18l6-6-6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    /** @param array<string,mixed> $props */
    public static function wrap(string $display, string $track, array $props, string $label = ''): string
    {
        if (!in_array($display, ['carousel', 'slideshow'], true)) {
            return $track;
        }
        $autoplay = !array_key_exists('autoplay', $props) || !empty($props['autoplay']);
        $interval = max(2000, (int) ($props['interval'] ?? 5000));
        $name = trim($label) !== '' ? $label : ($display === 'carousel' ? 'Carousel' : 'Slideshow');
        $e = fn(string $value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $pause = $autoplay ? '<button type="button" class="pc-slider-pause" data-pc-pause aria-label="Pause" aria-pressed="false"><span aria-hidden="true"></span></button>' : '';

        return '<div class="pc-interactive pc-is-' . $display . '" data-pc-interactive="' . $display . '" data-pc-autoplay="' . ($autoplay ? 'true' : 'false') . '" data-pc-interval="' . $interval . '" role="region" aria-roledescription="' . $display . '" aria-label="' . $e($name) . '" tabindex="0">'
            . $track
            . '<div class="pc-slider-nav"><button type="button" class="pc-slider-arrow" data-pc-previous aria-label="Previous slide">' . self::PREVIOUS . '</button>'
            . '<div class="pc-slider-dots" data-pc-dots role="group" aria-label="Choose a slide"></div>' . $pause
            . '<button type="button" class="pc-slider-arrow" data-pc-next aria-label="Next slide">' . self::NEXT . '</button></div></div>';
    }
}
