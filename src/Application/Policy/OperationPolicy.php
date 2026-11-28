<?php

declare(strict_types=1);

namespace PageCarton\Application\Policy;

/** Decides which operations an AI task may make, and tells the model so up front. */
interface OperationPolicy
{
    /** @param array<string,mixed> $operation */
    public function allows(array $operation): bool;

    /** Plain-language limits added to the model's instructions. */
    public function guidance(): string;
}
