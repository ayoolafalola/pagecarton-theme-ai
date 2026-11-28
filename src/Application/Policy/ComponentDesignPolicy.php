<?php

declare(strict_types=1);

namespace PageCarton\Application\Policy;

/** Presentation settings of one section only: its variant, style, columns and whether images show. */
final class ComponentDesignPolicy implements OperationPolicy
{
    /** @param list<string> $styleIds collection presentation styles the model may pick from */
    public function __construct(private readonly string $page, private readonly string $component, private readonly array $styleIds = []) {}

    public function allows(array $operation): bool
    {
        $target = (string) ($operation['target'] ?? '');
        $prefix = $this->page . '.' . $this->component . '.';

        return $target === $prefix . 'variant'
            || $target === $prefix . 'props._style'
            || str_starts_with($target, $prefix . 'props._style.')
            || in_array($target, [$prefix . 'props.style', $prefix . 'props.show_image', $prefix . 'props.columns'], true);
    }

    public function guidance(): string
    {
        $styles = $this->styleIds === [] ? '' : ' For collections, choose props.style from: ' . implode(', ', $this->styleIds) . '.';

        return 'Design only the selected component. Use variant and props._style.' . $styles . ' You may also set props.show_image boolean and props.columns from 1 to 4. Content type and presentation style are independent. Do not edit textual content or content type.';
    }
}
