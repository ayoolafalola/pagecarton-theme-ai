<?php

declare(strict_types=1);

namespace PageCarton\AI;

final class AIResponse
{
    public function __construct(public readonly array $data) {}

    public function operations(): array
    {
        return $this->data['operations'] ?? [];
    }
}
