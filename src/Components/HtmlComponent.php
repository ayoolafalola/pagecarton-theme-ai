<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class HtmlComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'html';
    }

    public function schema(): array
    {
        return ['required' => ['html'],'properties' => ['html' => 'string']];
    }

    public function renderEditor(ThemeComponent $component, ThemeState $theme): string
    {
        return $this->render($component, $theme, true);
    }

    public function renderExport(ThemeComponent $component, ThemeState $theme): string
    {
        return $this->render($component, $theme, false);
    }

    private function render(ThemeComponent $component, ThemeState $theme, bool $editor): string
    {
        return $this->section($component, $this->sanitize((string) ($component->props['html'] ?? '')), $editor, $theme);
    }

    private function sanitize(string $html): string
    {
        if (preg_match('/<\?(?:php|=)|<\s*(?:script|iframe|object|embed|link|meta)\b/i', $html)) {
            throw new \InvalidArgumentException('HTML contains blocked executable or embedded content.');
        }
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $html) ?? '';
        return $html;
    }
}
