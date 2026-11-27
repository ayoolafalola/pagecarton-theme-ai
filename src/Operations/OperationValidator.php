<?php

declare(strict_types=1);

namespace PageCarton\Operations;

use PageCarton\Components\ComponentRegistry;
use PageCarton\Theme\ThemeOperation;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ValidationResult;

final class OperationValidator
{
    public function __construct(private readonly ComponentRegistry $components = new ComponentRegistry()) {}

    public function validate(ThemeState $theme, ThemeOperation|array $input): ValidationResult
    {
        $r = ValidationResult::valid();
        try {
            $op = is_array($input) ? ThemeOperation::fromArray($input) : $input;
        } catch (\Throwable $e) {
            $r->add('operation', $e->getMessage());
            return $r;
        }
        if (!in_array($op->op, ['replace','update','add','remove','move'], true)) {
            $r->add('op', 'is unsupported');
        }
        if (!preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)+$/', $op->target)) {
            $r->add('target', 'has invalid syntax');
            return $r;
        }
        $parts = explode('.', $op->target);
        if ($parts[0] === 'pages') {
            if ($op->op !== 'add' || count($parts) !== 2) {
                $r->add('target', 'page creation target must be pages.<new-page-id>');
            }
            if (!is_array($op->value)) {
                $r->add('value', 'must be a page object');
                return $r;
            }
            $id = (string) ($op->value['id'] ?? '');
            if ($id === '' || $id !== ($parts[1] ?? '')) {
                $r->add('value.id', 'must match the target page ID');
            } elseif ($theme->findPage($id)) {
                $r->add('value.id', 'page already exists');
            }
            $path = (string) ($op->value['path'] ?? '');
            foreach ($theme->pages as $existing) {
                if ($existing->path === $path) {
                    $r->add('value.path', 'page path already exists');
                }
            }
            foreach ($op->value['sections'] ?? [] as $index => $section) {
                if (!is_array($section) || !$this->components->has((string) ($section['type'] ?? ''))) {
                    $r->add("value.sections.{$index}.type", 'is not registered');
                } elseif ($this->componentIdExists($theme, (string) ($section['id'] ?? ''))) {
                    $r->add("value.sections.{$index}.id", 'already exists');
                }
            }
            return $r;
        }
        if (in_array($parts[0], ['theme','site','settings','design','navigation','assets','content'], true)) {
            if (!in_array($op->op, ['replace','update'], true)) {
                $r->add('op', 'root theme fields only support replace or update');
            }
            if (count($parts) < 2) {
                $r->add('target', 'must address a root property');
            }
            if ($op->op === 'replace' && !$this->rootPropertyExists($theme, $parts)) {
                $r->add('target', 'property does not exist');
            }
            return $r;
        }
        $page = $theme->findPage($parts[0]);
        if (!$page) {
            $r->add('target', 'page does not exist');
            return $r;
        }
        if (in_array($parts[1] ?? '', ['title','path','description','settings'], true)) {
            if (!in_array($op->op, ['replace','update'], true)) {
                $r->add('op', 'page fields only support replace or update');
            }
            if ($op->op === 'replace' && !$this->pagePropertyExists($page, array_slice($parts, 1))) {
                $r->add('target', 'property does not exist');
            }
            return $r;
        }
        if ($op->op === 'add') {
            if (($parts[1] ?? '') !== 'sections' || count($parts) !== 2) {
                $r->add('target', 'add target must be <page>.sections');
            }
            if (!is_array($op->value)) {
                $r->add('value', 'must be a component object');
            } elseif (!$this->components->has((string) ($op->value['type'] ?? ''))) {
                $r->add('value.type', 'is not registered');
            } elseif ($this->componentIdExists($theme, (string) ($op->value['id'] ?? ''))) {
                $r->add('value.id', 'already exists');
            }
            if ($op->after !== null && $op->after !== '__first__' && !$theme->findComponent($parts[0], $op->after)) {
                $r->add('after', 'component does not exist');
            }
            return $r;
        }
        $component = $theme->findComponent($parts[0], $parts[1] ?? '');
        if (!$component) {
            $r->add('target', 'component does not exist');
        }
        if ($op->op === 'move' && ($op->after === null || (!$theme->findComponent($parts[0], $op->after) && $op->after !== '__first__'))) {
            $r->add('after', 'component does not exist');
        }
        if (in_array($op->op, ['replace','update'], true) && count($parts) < 3) {
            $r->add('target', 'must address a component property');
        }
        if ($op->op === 'replace' && $component && !$this->propertyExists($component, $parts)) {
            $r->add('target', 'property does not exist');
        }
        return $r;
    }

    private function componentIdExists(ThemeState $theme, string $id): bool
    {
        foreach ($theme->pages as $page) {
            foreach ($page->sections as $component) {
                if ($component->id === $id) {
                    return true;
                }
            }
        }
        return false;
    }

    private function propertyExists(object $component, array $parts): bool
    {
        $path = array_slice($parts, 2);
        if ($path === []) {
            return false;
        }
        $first = array_shift($path);
        if ($first === 'props') {
            $value = $component->props;
            foreach ($path as $key) {
                if (!is_array($value) || !array_key_exists($key, $value)) {
                    return false;
                }
                $value = $value[$key];
            }
            return true;
        }
        return in_array($first, ['id','type','variant','contentRef'], true) && $path === [];
    }

    private function rootPropertyExists(ThemeState $theme, array $parts): bool
    {
        $value = $theme->{$parts[0]};
        foreach (array_slice($parts, 1) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return false;
            }
            $value = $value[$key];
        }
        return true;
    }

    private function pagePropertyExists(object $page, array $parts): bool
    {
        $first = array_shift($parts);
        if (!in_array($first, ['title','path','description','settings'], true)) {
            return false;
        }
        $value = $page->{$first};
        foreach ($parts as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return false;
            }
            $value = $value[$key];
        }
        return true;
    }
}
