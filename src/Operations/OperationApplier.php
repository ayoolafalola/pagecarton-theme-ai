<?php

declare(strict_types=1);

namespace PageCarton\Operations;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeOperation;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;
use RuntimeException;

class OperationApplier
{
    public function __construct(private readonly OperationValidator $validator = new OperationValidator()) {}

    public function apply(
        ThemeState $theme,
        ThemeOperation|array $operation,
    ): ThemeState {
        $this->validator->validate($theme, $operation)->throwIfInvalid();
        if (is_array($operation)) {
            $operation = ThemeOperation::fromArray($operation);
        }

        return match ($operation->op) {
            'replace', 'update' =>
                $this->replace($theme, $operation),

            'add' =>
                $this->add($theme, $operation),

            'remove' =>
                $this->remove($theme, $operation),

            'move' =>
                $this->move($theme, $operation),

            default =>
                throw new RuntimeException(
                    "Unsupported operation: {$operation->op}",
                ),
        };
    }

    public function applyMany(
        ThemeState $theme,
        array $operations,
    ): ThemeState {
        $working = $theme->copy();
        foreach ($operations as $operation) {
            $this->apply($working, $operation);
        }
        $this->replaceState($theme, $working);
        return $theme;
    }

    private function replace(
        ThemeState $theme,
        ThemeOperation $operation,
    ): ThemeState {
        $parts = $this->parseTarget($operation->target);

        if (count($parts) < 2) {
            throw new RuntimeException(
                "Invalid replace target: {$operation->target}",
            );
        }

        $pageId = array_shift($parts);

        if ($pageId === 'navigation' && $parts === ['all']) {
            $theme->navigation = (array) $operation->value;
            return $theme;
        }
        if (in_array($pageId, ['theme','site','settings','design','assets','content'], true)) {
            $this->setArrayValue($theme->{$pageId}, $parts, $operation->value);
            return $theme;
        }

        $page = $theme->findPage($pageId);

        if (!$page) {
            throw new RuntimeException(
                "Page not found: {$pageId}",
            );
        }

        if (in_array($parts[0] ?? '', ['title','path','description','settings'], true)) {
            $property = array_shift($parts);
            if ($parts === []) {
                $page->{$property} = $operation->value;
            } else {
                $this->setArrayValue($page->{$property}, $parts, $operation->value);
            }
            return $theme;
        }

        $componentId = array_shift($parts);

        $component = $theme->findComponent(
            $pageId,
            $componentId,
        );

        if (!$component) {
            throw new RuntimeException(
                "Component not found: {$pageId}.{$componentId}",
            );
        }

        if (empty($parts)) {
            throw new RuntimeException(
                "Nothing to replace in target: {$operation->target}",
            );
        }

        $this->setNestedValue(
            $component,
            $parts,
            $operation->value,
        );

        return $theme;
    }

    private function add(
        ThemeState $theme,
        ThemeOperation $operation,
    ): ThemeState {
        $parts = $this->parseTarget($operation->target);

        if (($parts[0] ?? '') === 'pages' && count($parts) === 2) {
            $page = ThemePage::fromArray((array) $operation->value);
            $theme->pages[] = $page;
            $linked = false;
            foreach ($theme->navigation as $item) {
                if (($item['path'] ?? null) === $page->path) {
                    $linked = true;
                }
            }
            if (!$linked) {
                $theme->navigation[] = ['label' => $page->title, 'path' => $page->path];
            }
            return $theme;
        }

        if (count($parts) !== 2) {
            throw new RuntimeException(
                "Add currently expects a page target: {$operation->target}",
            );
        }

        [$pageId, $collection] = $parts;

        $page = $theme->findPage($pageId);

        if (!$page) {
            throw new RuntimeException(
                "Page not found: {$pageId}",
            );
        }

        if ($collection !== 'sections') {
            throw new RuntimeException(
                "Unsupported add collection: {$collection}",
            );
        }

        $component = $operation->value;

        if ($component instanceof ThemeComponent) {
            $added = $component;
        } elseif (is_array($component)) {
            $added = ThemeComponent::fromArray($component);
        } else {
            throw new RuntimeException(
                'Added section must be an array or ThemeComponent.',
            );
        }

        if ($operation->after === '__first__') {
            array_unshift($page->sections, $added);
        } elseif ($operation->after !== null) {
            foreach ($page->sections as $index => $section) {
                if ($section->id === $operation->after) {
                    array_splice($page->sections, $index + 1, 0, [$added]);
                    return $theme;
                }
            }
            throw new RuntimeException('Section insertion position was not found.');
        } else {
            $page->sections[] = $added;
        }

        return $theme;
    }

    private function remove(
        ThemeState $theme,
        ThemeOperation $operation,
    ): ThemeState {
        $parts = $this->parseTarget($operation->target);

        if (count($parts) !== 2) {
            throw new RuntimeException(
                "Invalid remove target: {$operation->target}",
            );
        }

        [$pageId, $componentId] = $parts;

        $page = $theme->findPage($pageId);

        if (!$page) {
            throw new RuntimeException(
                "Page not found: {$pageId}",
            );
        }

        foreach ($page->sections as $index => $section) {
            if ($section->id === $componentId) {
                array_splice($page->sections, $index, 1);

                return $theme;
            }
        }

        throw new RuntimeException(
            "Component not found: {$pageId}.{$componentId}",
        );
    }

    private function move(
        ThemeState $theme,
        ThemeOperation $operation,
    ): ThemeState {
        [$pageId,$componentId] = $this->parseTarget($operation->target);
        $page = $theme->findPage($pageId);
        $movingIndex = null;
        foreach ($page->sections as $i => $section) {
            if ($section->id === $componentId) {
                $movingIndex = $i;
                break;
            }
        }
        $moving = $page->sections[$movingIndex];
        array_splice($page->sections, $movingIndex, 1);
        if ($operation->after === '__first__') {
            array_unshift($page->sections, $moving);
            return $theme;
        }
        foreach ($page->sections as $i => $section) {
            if ($section->id === $operation->after) {
                array_splice($page->sections, $i + 1, 0, [$moving]);
                return $theme;
            }
        }
        throw new RuntimeException('Move destination not found.');
    }

    private function replaceState(ThemeState $target, ThemeState $source): void
    {
        foreach (['theme','site','settings','design','navigation','assets','content','pages'] as $property) {
            $target->{$property} = $source->{$property};
        }
    }

    private function parseTarget(string $target): array
    {
        return array_values(
            array_filter(
                explode('.', $target),
                static fn($part) => $part !== '',
            ),
        );
    }

    private function setNestedValue(
        ThemeComponent $component,
        array $path,
        mixed $value,
    ): void {
        $first = array_shift($path);

        if ($first === 'props') {
            if (empty($path)) {
                $component->props = (array) $value;
                return;
            }

            $this->setArrayValue(
                $component->props,
                $path,
                $value,
            );

            return;
        }

        if ($first === 'type') {
            if (!empty($path)) {
                throw new RuntimeException(
                    'Invalid component type target.',
                );
            }

            $component->type = (string) $value;
            return;
        }

        if ($first === 'id') {
            if (!empty($path)) {
                throw new RuntimeException(
                    'Invalid component ID target.',
                );
            }

            $component->id = (string) $value;
            return;
        }

        if ($first === 'variant') {
            if (!empty($path)) {
                throw new RuntimeException('Invalid component variant target.');
            }
            $component->variant = $value === null || $value === '' ? null : (string) $value;
            return;
        }

        throw new RuntimeException(
            "Unsupported component property: {$first}",
        );
    }

    private function setArrayValue(
        array &$array,
        array $path,
        mixed $value,
    ): void {
        $key = array_shift($path);

        if (empty($path)) {
            $array[$key] = $value;
            return;
        }

        if (!isset($array[$key]) || !is_array($array[$key])) {
            $array[$key] = [];
        }

        $this->setArrayValue(
            $array[$key],
            $path,
            $value,
        );
    }
}
