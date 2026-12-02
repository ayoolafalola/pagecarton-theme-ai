<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

/** Frequently asked questions as native <details> disclosure panels: keyboard and screen-reader friendly without script. */
final class FaqComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'faq';
    }

    public function schema(): array
    {
        return ['required' => ['heading'], 'properties' => ['heading' => 'string', 'description' => 'string', 'items' => 'array', 'open_first' => 'boolean']];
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
        $intro = '<h2>' . $this->e($p['heading'] ?? '') . '</h2>' . (trim((string) ($p['description'] ?? '')) !== '' ? '<p>' . $this->e($p['description']) . '</p>' : '');
        $list = '';
        foreach (CollectionCard::items($p) as $index => $item) {
            $question = trim((string) ($item['title'] ?? ''));
            if ($question === '') {
                continue;
            }
            $open = $index === 0 && !empty($p['open_first']) ? ' open' : '';
            $answer = implode('', array_map(fn(string $line) => '<p>' . $this->e($line) . '</p>', array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n/', (string) ($item['text'] ?? '')) ?: []))));
            $list .= '<details' . $open . '><summary>' . $this->e($question) . '</summary><div class="pc-faq-answer">' . $answer . '</div></details>';
        }

        return $this->section($c, '<div class="pc-faq-intro">' . $intro . '</div><div class="pc-faq-list">' . $list . '</div>', $editor, $t);
    }
}
