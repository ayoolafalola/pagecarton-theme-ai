<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class HeroComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'hero';
    }

    public function schema(): array
    {
        return ['required' => ['heading'], 'properties' => ['heading' => 'string','description' => 'string','button' => 'array','image' => 'string']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, true);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->render($c, $t, false);
    }

    private function render(ThemeComponent $c, ThemeState $t, bool $editor): string
    {
        $p = $this->props($c, $t);
        $body = '<div class="pc-hero-content">' . $this->icon($p['icon'] ?? '') . '<h1>' . $this->e($p['heading'] ?? '') . '</h1>';
        if (!empty($p['description'])) {
            $body .= '<p>' . $this->e($p['description']) . '</p>';
        }
        if (!empty($p['button']['text'])) {
            $body .= '<a class="pc-button" href="' . $this->e($p['button']['url'] ?? '#') . '">' . $this->e($p['button']['text']) . '</a>';
        }
        // The image-background layout shows the hero image behind the text instead of below it.
        $background = $c->variant === 'image-background' && !empty($p['image']) ? (string) $p['image'] : null;
        if (!empty($p['image']) && $background === null) {
            $body .= '<img class="pc-section-image" src="' . $this->e($this->asset((string) $p['image'], $t, $editor)) . '" alt="' . $this->e($p['image_alt'] ?? '') . '">';
        }
        return $this->section($c, $body . '</div>', $editor, $t, $background);
    }
}
