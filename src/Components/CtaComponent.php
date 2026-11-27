<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class CtaComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'cta';
    }

    public function schema(): array
    {
        return ['required' => ['heading'],'properties' => ['heading' => 'string','text' => 'string','button' => 'array']];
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
        $b = $this->icon($p['icon'] ?? '') . '<h2>' . $this->e($p['heading'] ?? '') . '</h2>';
        if (!empty($p['text'])) {
            $b .= '<p>' . $this->e($p['text']) . '</p>';
        }
        if (!empty($p['button']['text'])) {
            $b .= '<a class="pc-button" href="' . $this->e($p['button']['url'] ?? '#') . '">' . $this->e($p['button']['text']) . '</a>';
        }
        return $this->section($c, $b, $editor, $t);
    }
}
