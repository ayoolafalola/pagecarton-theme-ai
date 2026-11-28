<?php

declare(strict_types=1);

namespace PageCarton\Application\Policy;

/** Any operation the validators accept. */
final class FullEditPolicy implements OperationPolicy
{
    public function allows(array $operation): bool
    {
        return true;
    }

    public function guidance(): string
    {
        return '';
    }
}
