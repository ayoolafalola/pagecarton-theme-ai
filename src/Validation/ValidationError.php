<?php

declare(strict_types=1);

namespace PageCarton\Validation;

final class ValidationError
{
    public function __construct(
        public readonly string $path,
        public readonly string $message,
        public readonly string $code = 'VALIDATION_ERROR',
    ) {}

    public function toArray(): array
    {
        return ['code' => $this->code, 'path' => $this->path, 'message' => $this->message];
    }
}
