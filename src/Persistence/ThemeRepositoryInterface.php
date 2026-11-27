<?php

declare(strict_types=1);

namespace PageCarton\Persistence;

use PageCarton\Theme\ThemeState;

interface ThemeRepositoryInterface
{
    public function save(string $id, ThemeState $theme): void;

    public function load(string $id): ThemeState;

    public function exists(string $id): bool;

    public function list(): array;

    public function delete(string $id): void;
}
