<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class TextComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'text';
    }

    public function schema(): array
    {
        return ['required' => ['content'],'properties' => ['heading' => 'string','content' => 'string']];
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
        $b = $this->icon($p['icon'] ?? '');
        $b .= !empty($p['heading']) ? '<h2>' . $this->e($p['heading']) . '</h2>' : '';
        $b .= '<p>' . $this->e($p['content'] ?? '') . '</p>';
        if (!empty($p['image'])) {
            $b .= '<img class="pc-section-image" src="' . $this->e($this->asset((string) $p['image'], $t, $editor)) . '" alt="' . $this->e($p['image_alt'] ?? '') . '">';
        }
        return $this->section($c, $b, $editor, $t);
    }
}
