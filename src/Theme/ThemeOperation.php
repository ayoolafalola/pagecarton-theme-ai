<?php

declare(strict_types=1);

namespace PageCarton\Theme;

use InvalidArgumentException;

class ThemeOperation
{
    public string $op;

    public string $target;

    public mixed $value;

    public ?string $after;

    public function __construct(
        string $op,
        string $target,
        mixed $value = null,
        ?string $after = null,
    ) {
        if ($op === '') {
            throw new InvalidArgumentException(
                'Operation type cannot be empty.',
            );
        }

        if ($target === '') {
            throw new InvalidArgumentException(
                'Operation target cannot be empty.',
            );
        }

        $this->op = $op;
        $this->target = $target;
        $this->value = $value;
        $this->after = $after;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['op'] ?? ''),
            (string) ($data['target'] ?? ''),
            $data['value'] ?? null,
            isset($data['after']) ? (string) $data['after'] : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'op' => $this->op,
            'target' => $this->target,
            'value' => $this->value,
            'after' => $this->after,
        ], static fn($value) => $value !== null);
    }
}
