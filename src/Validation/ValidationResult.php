<?php

declare(strict_types=1);

namespace PageCarton\Validation;

final class ValidationResult
{
    /** @param ValidationError[] $errors */
    public function __construct(private array $errors = []) {}

    public static function valid(): self
    {
        return new self();
    }

    public function add(string $path, string $message, string $code = 'VALIDATION_ERROR'): void
    {
        $this->errors[] = new ValidationError($path, $message, $code);
    }

    public function merge(self $other): void
    {
        array_push($this->errors, ...$other->errors());
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /** @return ValidationError[] */
    public function errors(): array
    {
        return $this->errors;
    }

    public function messages(): array
    {
        return array_map(fn($e) => $e->path . ': ' . $e->message, $this->errors);
    }

    public function throwIfInvalid(): void
    {
        if (!$this->isValid()) {
            throw new \InvalidArgumentException(implode("\n", $this->messages()));
        }
    }
}
