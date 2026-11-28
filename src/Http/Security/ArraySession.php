<?php

declare(strict_types=1);

namespace PageCarton\Http\Security;

/** In-memory session for tests and command-line use. */
final class ArraySession implements SessionInterface
{
    /** @var array<string,mixed> */
    private array $data = [];

    public int $regenerations = 0;

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function regenerate(): void
    {
        $this->regenerations++;
    }
}
