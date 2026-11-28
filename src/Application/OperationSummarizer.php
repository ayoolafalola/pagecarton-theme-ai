<?php

declare(strict_types=1);

namespace PageCarton\Application;

use PageCarton\Theme\ThemeState;

/** Describes an operation in plain language, e.g. "Home › Hero: heading “Welcome” → “Shop the sale”". */
final class OperationSummarizer
{
    private const SECTION_NAMES = [
        'hero' => 'Hero', 'text' => 'Text', 'cta' => 'Call to action', 'collection' => 'Collection',
        'category-list' => 'Categories', 'product-grid' => 'Products', 'cart' => 'Cart', 'html' => 'Custom HTML',
    ];

    /** @param array<string,mixed> $operation */
    public function summarize(ThemeState $theme, array $operation): string
    {
        $op = (string) ($operation['op'] ?? '');
        $target = (string) ($operation['target'] ?? '');
        $value = $operation['value'] ?? null;
        $parts = $target === '' ? [] : explode('.', $target);

        if ($parts !== [] && $parts[0] === 'pages' && $op === 'add') {
            $title = is_array($value) ? (string) ($value['title'] ?? $parts[1] ?? 'page') : ($parts[1] ?? 'page');

            return 'Add page “' . $title . '”';
        }
        $page = $parts !== [] ? $theme->findPage($parts[0]) : null;
        if ($page === null) {
            return $this->describeField($op, ucfirst(implode(' › ', $parts)), $this->read($theme->toArray(), $parts), $value);
        }
        $pageName = $page->title !== '' ? $page->title : $page->id;
        if (count($parts) === 2 && $parts[1] === 'sections' && $op === 'add') {
            $type = is_array($value) ? (string) ($value['type'] ?? 'section') : 'section';

            return 'Add ' . strtolower(self::SECTION_NAMES[$type] ?? $type) . ' section to ' . $pageName;
        }
        $component = isset($parts[1]) ? $theme->findComponent($page->id, $parts[1]) : null;
        if ($component === null) {
            $field = array_slice($parts, 1);

            return $this->describeField($op, $pageName . ($field === [] ? '' : ' › ' . implode('.', $field)), $this->read($page->toArray(), $field), $value);
        }
        $label = $pageName . ' › ' . (self::SECTION_NAMES[$component->type] ?? ucfirst($component->type));
        $field = array_slice($parts, 2);
        if ($field === []) {
            return match ($op) {
                'remove' => 'Remove ' . $label . ' section',
                'move' => 'Move ' . $label . ' section' . (($operation['after'] ?? null) === '__first__' ? ' to the top' : ''),
                default => 'Change ' . $label . ' section',
            };
        }
        if ($field[0] === 'props') {
            $field = array_slice($field, 1);
        }
        $name = implode(' ', array_map(fn($part) => str_replace('_', ' ', ltrim($part, '_')), $field));

        return $this->describeField($op, $label . ': ' . $name, $this->read($component->props, $field === [] ? [] : $field), $value, true);
    }

    /** @param list<string> $path */
    private function read(mixed $data, array $path): mixed
    {
        foreach ($path as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)) {
                return null;
            }
            $data = $data[$key];
        }

        return $data;
    }

    private function describeField(string $op, string $label, mixed $before, mixed $after, bool $labelHasColon = false): string
    {
        $separator = $labelHasColon ? ' ' : ': ';
        if ($op === 'remove') {
            return 'Remove ' . $label;
        }
        if (is_scalar($after) || $after === null) {
            $afterText = $this->quote($after);
            if (is_scalar($before) && $before !== '') {
                return $label . $separator . $this->quote($before) . ' → ' . $afterText;
            }

            return $label . $separator . 'set to ' . $afterText;
        }

        return 'Update ' . $label;
    }

    private function quote(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'on' : 'off';
        }
        if ($value === null) {
            return 'empty';
        }
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)) ?? '');
        if (mb_strlen($text) > 60) {
            $text = mb_substr($text, 0, 57) . '…';
        }

        return is_numeric($value) ? $text : '“' . $text . '”';
    }
}
