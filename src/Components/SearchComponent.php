<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

/**
 * A search box. Submitting opens the site's search results (PageCarton's /search page); while the
 * visitor types, cards further down the same page are filtered so they see matches straight away.
 */
final class SearchComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'search';
    }

    public function schema(): array
    {
        return ['required' => [], 'properties' => ['heading' => 'string', 'placeholder' => 'string', 'button_text' => 'string']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, self::markup($this->props($c, $t)), true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, self::markup($this->props($c, $t)), false, $t);
    }

    /** @param array<string,mixed> $p */
    public static function markup(array $p): string
    {
        $e = fn(mixed $value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $heading = trim((string) ($p['heading'] ?? ''));
        $placeholder = trim((string) ($p['placeholder'] ?? '')) ?: 'Search products';

        return ($heading !== '' ? '<h2>' . $e($heading) . '</h2>' : '')
            . '<form class="pc-search-form" role="search" action="/search" method="get" data-pc-search>'
            . '<label class="pc-visually-hidden" for="pc-search-q">' . $e($placeholder) . '</label>'
            . '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
            . '<input id="pc-search-q" type="search" name="q" placeholder="' . $e($placeholder) . '" autocomplete="off">'
            . '<button class="pc-button" type="submit">' . $e(trim((string) ($p['button_text'] ?? '')) ?: 'Search') . '</button>'
            . '<p class="pc-search-status" aria-live="polite" hidden></p></form>';
    }
}
