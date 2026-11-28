<?php

declare(strict_types=1);

namespace PageCarton\Application\Exception;

/** The theme changed since the client loaded it; the client should reload and retry. */
final class VersionConflictException extends \RuntimeException
{
    public function __construct(public readonly int $expectedVersion, public readonly int $currentVersion)
    {
        parent::__construct("This theme changed since you loaded it (you had version {$expectedVersion}, it is now version {$currentVersion}). Reload to see the latest changes.");
    }
}
