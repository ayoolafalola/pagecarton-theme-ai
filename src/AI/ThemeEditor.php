<?php

declare(strict_types=1);

namespace PageCarton\AI;

use PageCarton\Components\ComponentRegistry;
use PageCarton\Context\ContextManager;
use PageCarton\Operations\OperationApplier;
use PageCarton\Theme\ThemeState;

final class ThemeEditor
{
    public function __construct(
        private readonly AIClientInterface $client,
        private readonly ContextManager $context = new ContextManager(),
        private readonly OperationApplier $applier = new OperationApplier(),
        private readonly ComponentRegistry $components = new ComponentRegistry(),
    ) {}

    public function operations(
        ThemeState $theme,
        string $instruction,
        ?string $pageId = null,
        ?string $componentId = null,
    ): array {
        $ctx = $this->context->forEdit($theme, $pageId, $componentId);
        $raw = $this->client->complete(new AIRequest('edit_theme', $instruction, $ctx, SchemaFactory::operations()))->operations();
        $normalized = [];
        foreach ($raw as $operation) {
            $operation = $this->normalizeOperation($theme, $operation, $pageId);
            if ($operation !== null) {
                $normalized[] = $operation;
            }
        }
        if ($normalized === []) {
            throw new \RuntimeException('AI did not return any edits for fields or components that exist in this theme.');
        }
        return $normalized;
    }

    public function edit(
        ThemeState $theme,
        string $instruction,
        ?string $pageId = null,
        ?string $componentId = null,
    ): ThemeState {
        return $this->applier->applyMany($theme, $this->operations($theme, $instruction, $pageId, $componentId));
    }

    private function normalizeOperation(ThemeState $theme, array $operation, ?string $pageId): ?array
    {
        $target = trim((string) ($operation['target'] ?? ''), " /\t\n\r\0\x0B");
        $target = str_replace('/', '.', $target);
        $target = preg_replace('/\.+/', '.', $target) ?? $target;
        if (str_starts_with($target, 'page.') && ($operation['op'] ?? '') === 'add') {
            $target = 'pages.' . substr($target, 5);
        } elseif (str_starts_with($target, 'pages.')) {
            $pageTarget = explode('.', $target);
            if (($operation['op'] ?? '') !== 'add' || count($pageTarget) > 2 || $theme->findPage($pageTarget[1] ?? '')) {
                $target = substr($target, 6);
            }
        } elseif (str_starts_with($target, 'page.')) {
            if ($pageId === null) {
                return null;
            }
            $target = $pageId . substr($target, 4);
        }
        if (str_starts_with($target, 'components.')) {
            if ($pageId === null) {
                return null;
            }
            $parts = explode('.', $target);
            $selector = $parts[1] ?? '';
            $component = $theme->findComponent($pageId, $selector);
            if (!$component) {
                $page = $theme->findPage($pageId);
                foreach ($page?->sections ?? [] as $candidate) {
                    if ($candidate->type === $selector) {
                        $component = $candidate;
                        break;
                    }
                }
            }
            if (!$component) {
                return null;
            }
            $tail = array_slice($parts, 2);
            if (($tail[0] ?? '') === 'properties') {
                $tail[0] = 'props';
            }
            $target = $pageId . '.' . $component->id . '.' . implode('.', $tail);
        }
        $target = str_replace('.properties.', '.props.', $target);
        $operation['target'] = trim($target, '.');
        if (($operation['op'] ?? '') === 'add' && str_starts_with($operation['target'], 'pages.')) {
            $operation['value'] = $this->normalizePage((array) ($operation['value'] ?? []), substr($operation['target'], 6));
        }
        if (($operation['op'] ?? '') === 'add' && str_ends_with($operation['target'], '.sections') && is_array($operation['value']) && array_is_list($operation['value'])) {
            $sections = array_values(array_filter($operation['value'], fn($section) => is_array($section) && $this->components->has((string) ($section['type'] ?? ''))));
            if ($sections === []) {
                return null;
            }
            $operation['value'] = $sections[0];
        }
        if (($operation['op'] ?? '') === 'add' && str_contains($operation['target'], '.props.')) {
            $operation['op'] = 'update';
        }
        return $operation;
    }

    private function normalizePage(array $page, string $targetId): array
    {
        $id = (string) ($page['id'] ?? $targetId);
        $sections = $page['sections'] ?? $page['components'] ?? [];
        $normalized = [];
        foreach ($sections as $index => $section) {
            if (!is_array($section)) {
                continue;
            }
            $type = (string) ($section['type'] ?? 'text');
            if (!$this->components->has($type)) {
                continue;
            }
            $componentId = $id . '_' . ((string) ($section['id'] ?? $type . '_' . ($index + 1)));
            $props = (array) ($section['props'] ?? []);
            if ($type === 'hero') {
                $props += ['heading' => (string) ($page['title'] ?? ucwords(str_replace('-', ' ', $id))),'description' => (string) ($page['description'] ?? '')];
            } elseif ($type === 'cta') {
                $props += ['heading' => 'Ready to get started?','text' => 'Contact us to learn more.'];
            } elseif ($type === 'collection') {
                $props += ['heading' => (string) ($page['title'] ?? 'Latest'),'post_type' => 'post'];
            } else {
                $props += ['heading' => (string) ($page['title'] ?? ''),'content' => (string) ($page['description'] ?? 'Add your content here.')];
            }
            $normalized[] = ['id' => $componentId,'type' => $type,'variant' => $section['variant'] ?? null,'props' => $props,'children' => []];
        }
        return ['id' => $id,'path' => (string) ($page['path'] ?? '/' . $id),'title' => (string) ($page['title'] ?? ucwords(str_replace('-', ' ', $id))),'description' => (string) ($page['description'] ?? ''),'settings' => (array) ($page['settings'] ?? []),'sections' => $normalized];
    }
}
