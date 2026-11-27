<?php

declare(strict_types=1);

namespace PageCarton\AI;

final class AIRequest
{
    public function __construct(
        public readonly string $action,
        public readonly string $instruction,
        public readonly array $context = [],
        public readonly array $schema = [],
    ) {}

    public function toArray(): array
    {
        return ['action' => $this->action,'instruction' => $this->instruction,'context' => $this->context,'schema' => $this->schema];
    }
}
