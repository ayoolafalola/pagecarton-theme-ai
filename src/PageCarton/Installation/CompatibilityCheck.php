<?php

declare(strict_types=1);

namespace PageCarton\PageCarton\Installation;

final class CompatibilityCheck
{
    public function __construct(
        public readonly string $code,
        public readonly bool $passed,
        public readonly string $message,
    ) {}

    public function toArray(): array
    {
        return ['code' => $this->code,'passed' => $this->passed,'message' => $this->message];
    }
}
