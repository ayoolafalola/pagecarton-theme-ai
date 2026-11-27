<?php

declare(strict_types=1);

namespace PageCarton\PageCarton\Installation;

final class CompatibilityReport
{
    private array $checks = [];

    public function add(string $code, bool $passed, string $message): void
    {
        $this->checks[] = new CompatibilityCheck($code, $passed, $message);
    }

    public function passed(): bool
    {
        foreach ($this->checks as $check) {
            if (!$check->passed) {
                return false;
            }
        }
        return true;
    }

    public function checks(): array
    {
        return $this->checks;
    }

    public function toArray(): array
    {
        return ['passed' => $this->passed(),'checks' => array_map(fn($check) => $check->toArray(), $this->checks)];
    }
}
