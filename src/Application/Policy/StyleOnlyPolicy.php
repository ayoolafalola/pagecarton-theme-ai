<?php

declare(strict_types=1);

namespace PageCarton\Application\Policy;

/** Design tokens, and any section's variant or style settings; never copy, pages, navigation or content. */
final class StyleOnlyPolicy implements OperationPolicy
{
    private const SECTION_STYLE = '/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.(variant|props\._style)(\.|$)/';

    public function allows(array $operation): bool
    {
        $target = (string) ($operation['target'] ?? '');

        return str_starts_with($target, 'design.') || $target === 'design' || preg_match(self::SECTION_STYLE, $target) === 1;
    }

    public function guidance(): string
    {
        return 'Suggest a cohesive visual style as operations only. Limit operations to design.* and, when a component is selected, its variant or props._style fields. Do not alter copy, pages, navigation, or content.';
    }
}
