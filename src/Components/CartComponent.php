<?php

declare(strict_types=1);

namespace PageCarton\Components;

use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;

/**
 * The shopping cart: each item with its quantity, price and a remove link, the order total,
 * a clear-cart link and the checkout button. With show_checkout on, the page also holds
 * PageCarton's checkout form under the cart, so the cart and checkout live on one page.
 */
final class CartComponent extends AbstractComponent
{
    /** The rows the editor shows in place of a real cart. */
    private const SAMPLE_ROWS = [['Wireless headphones', 1, '₦25,000'], ['Ceramic mug set', 2, '₦12,500'], ['Linen tote bag', 1, '₦8,500']];

    public function getType(): string
    {
        return 'cart';
    }

    public function schema(): array
    {
        return ['required' => ['heading'],'properties' => ['heading' => 'string','empty_text' => 'string','checkout_text' => 'string','continue_url' => 'string','show_checkout' => 'boolean']];
    }

    public function renderEditor(ThemeComponent $c, ThemeState $t): string
    {
        $p = $this->props($c, $t);
        $rows = '';
        $total = 0;
        foreach (self::SAMPLE_ROWS as [$name, $quantity, $price]) {
            $line = (int) preg_replace('/\D/', '', $price) * $quantity;
            $total += $line;
            $rows .= self::row($this->e($name), '#', (string) $quantity, $this->e($price), '₦' . number_format($line), '#');
        }
        $checkout = '<div class="pc-checkout-placeholder"><strong>Checkout form</strong><span>On your PageCarton site, shoppers enter their delivery details and choose how to pay here.</span></div>';

        return $this->section($c, self::markup($p, '3', $rows, '₦' . number_format($total), '#', $checkout), true, $t);
    }

    public function renderExport(ThemeComponent $c, ThemeState $t): string
    {
        // Outside the editor there is no cart to read, so this shows the empty state with a way back to the shop.
        return $this->section($c, self::markup($this->props($c, $t), '0', '', '', '#', ''), false, $t);
    }

    /**
     * The cart markup shared by the editor, the HTML5 export and the PageCarton export.
     * Values in $rows, $total and $clearUrl are already escaped (or PageCarton placeholders).
     *
     * @param array<string,mixed> $p
     * @param ?callable(string):string $href turns a site path into a link (the PageCarton export uses page files)
     */
    public static function markup(array $p, string $count, string $rows, string $total, string $clearUrl, string $checkout, ?callable $href = null): string
    {
        $href ??= fn(string $url) => $url;
        $e = fn(mixed $value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $showCheckout = !empty($p['show_checkout']);
        $continue = CollectionCard::href((string) ($p['continue_url'] ?? '/shop'));
        $checkoutHref = $showCheckout ? '#pc-checkout' : $href('/checkout');

        return '<h2>' . $e($p['heading'] ?? 'Your Cart') . '</h2>'
            . '<div class="pc-cart" data-pc-cart-items="' . $e($count) . '">'
            . '<div class="pc-cart-empty"><p>' . $e($p['empty_text'] ?? 'Your cart is empty.') . '</p><a class="pc-button" href="' . $e($href($continue)) . '">Continue shopping</a></div>'
            . '<div class="pc-cart-list" role="table" aria-label="Items in your cart"><div class="pc-cart-row pc-cart-head" role="row"><span role="columnheader">Item</span><span role="columnheader">Qty</span><span role="columnheader">Price</span><span role="columnheader">Total</span><span role="columnheader"><span class="pc-visually-hidden">Remove</span></span></div>' . $rows . '</div>'
            . '<div class="pc-cart-summary"><div class="pc-cart-total"><span>Order total</span><strong>' . $total . '</strong></div>'
            . '<div class="pc-actions"><a class="pc-button" href="' . $e($checkoutHref) . '">' . $e($p['checkout_text'] ?? 'Proceed to checkout') . '</a>'
            . '<a class="pc-button pc-button-secondary" href="' . $e($href($continue)) . '">Continue shopping</a>'
            . '<a class="pc-cart-clear" href="' . $clearUrl . '">Empty cart</a></div></div>'
            . '</div>'
            . ($showCheckout && $checkout !== '' ? '<div class="pc-checkout" id="pc-checkout"><h3>Delivery and payment</h3>' . $checkout . '</div>' : '');
    }

    /** One cart line; every value is already escaped (or a PageCarton placeholder). */
    public static function row(string $name, string $link, string $quantity, string $price, string $total, string $removeUrl): string
    {
        return '<div class="pc-cart-row" role="row"><a class="pc-cart-name" role="cell" href="' . $link . '">' . $name . '</a>'
            . '<span class="pc-cart-qty" role="cell"><span class="pc-cart-label">Qty </span>' . $quantity . '</span>'
            . '<span class="pc-cart-price" role="cell">' . $price . '</span><strong class="pc-cart-line" role="cell">' . $total . '</strong>'
            . '<a class="pc-cart-remove" role="cell" href="' . $removeUrl . '" aria-label="Remove ' . $name . '">×</a></div>';
    }
}
