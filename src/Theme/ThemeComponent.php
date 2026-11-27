<?php

declare(strict_types=1);

namespace PageCarton\Theme;

use InvalidArgumentException;

class ThemeComponent
{
    public string $id;

    public string $type;

    public array $props;

    public array $children;

    public ?string $variant;

    public ?string $contentRef;

    public function __construct(
        string $id,
        string $type,
        array $props = [],
        array $children = [],
        ?string $variant = null,
        ?string $contentRef = null,
    ) {
        if ($id === '') {
            throw new InvalidArgumentException('Component ID cannot be empty.');
        }

        if ($type === '') {
            throw new InvalidArgumentException('Component type cannot be empty.');
        }

        $this->id = $id;
        $this->type = $type;
        $this->props = $props;
        $this->children = $children;
        $this->variant = $variant;
        $this->contentRef = $contentRef;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['id'] ?? ''),
            (string) ($data['type'] ?? ''),
            $data['props'] ?? [],
            $data['children'] ?? [],
            isset($data['variant']) ? (string) $data['variant'] : null,
            isset($data['contentRef']) ? (string) $data['contentRef'] : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'type' => $this->type,
            'props' => $this->props,
            'children' => $this->children,
            'variant' => $this->variant,
            'contentRef' => $this->contentRef,
        ], static fn($value) => $value !== null && $value !== []);
    }
}
