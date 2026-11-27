<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

interface ComponentInterface
{
    public function getType(): string;

    public function schema(): array;

    public function renderEditor(ThemeComponent $component, ThemeState $theme): string;

    public function renderExport(ThemeComponent $component, ThemeState $theme): string;
}
