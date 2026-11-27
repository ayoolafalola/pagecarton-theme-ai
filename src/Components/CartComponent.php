<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

final class CartComponent extends AbstractComponent
{
    public function getType(): string
    {
        return 'cart';
    }

    public function schema(): array
    {
        return ['required' => ['heading'],'properties' => ['heading' => 'string','empty_text' => 'string','checkout_text' => 'string']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        return $this->section($c, '<h2>' . $this->e($p['heading'] ?? 'Your Cart') . '</h2><div class="pc-cart-preview"><span>2 sample items</span><strong>₦37,500</strong><a class="pc-button" href="#">' . $this->e($p['checkout_text'] ?? 'Checkout') . '</a></div>', true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        return $this->section($c, '<h2>' . $this->e($c->props['heading'] ?? 'Your Cart') . '</h2>', false, $t);
    }
}
