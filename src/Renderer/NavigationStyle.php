<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

/**
 * How the site header and its navigation look: layout, background, link style, stickiness, an
 * optional header button and the mobile menu. Stored in design.navigation; every value is checked
 * against the options below when rendering, so stored data can only pick from known classes.
 */
final class NavigationStyle
{
    public const LAYOUTS = [
        'standard' => 'Logo left, links right',
        'centered' => 'Logo centered above links',
        'split' => 'Links centered, button right',
        'minimal' => 'Menu button only',
    ];

    public const BACKGROUNDS = [
        'light' => 'Page background',
        'surface' => 'Soft surface',
        'dark' => 'Dark',
        'primary' => 'Brand color',
        'transparent' => 'None',
    ];

    public const LINK_STYLES = [
        'plain' => 'Plain',
        'underline' => 'Underline',
        'pill' => 'Pills',
        'caps' => 'Small capitals',
    ];

    public const MOBILE = [
        'menu' => 'Collapse into a menu button',
        'wrap' => 'Wrap links under the logo',
    ];

    public const DEFAULTS = ['preset' => 'classic', 'layout' => 'standard', 'background' => 'light', 'link_style' => 'plain', 'sticky' => true, 'mobile' => 'menu', 'cta' => ['text' => '', 'url' => '']];

    /** Ready-made navigation designs. A preset's button is only a suggestion; a button the user set is kept. */
    public const PRESETS = [
        'classic' => ['name' => 'Classic', 'description' => 'Logo left, plain links right.', 'layout' => 'standard', 'background' => 'light', 'link_style' => 'plain', 'sticky' => true, 'mobile' => 'menu'],
        'centered' => ['name' => 'Centered logo', 'description' => 'Logo centered above small-caps links.', 'layout' => 'centered', 'background' => 'light', 'link_style' => 'caps', 'sticky' => true, 'mobile' => 'menu'],
        'split' => ['name' => 'Split with button', 'description' => 'Centered links and a call-to-action button.', 'layout' => 'split', 'background' => 'light', 'link_style' => 'plain', 'sticky' => true, 'mobile' => 'menu', 'cta' => ['text' => 'Get started', 'url' => '/contact']],
        'dark' => ['name' => 'Bold dark bar', 'description' => 'A dark header with a button.', 'layout' => 'standard', 'background' => 'dark', 'link_style' => 'plain', 'sticky' => true, 'mobile' => 'menu', 'cta' => ['text' => 'Contact us', 'url' => '/contact']],
        'brand' => ['name' => 'Brand color bar', 'description' => 'Header in your primary color with underlined links.', 'layout' => 'standard', 'background' => 'primary', 'link_style' => 'underline', 'sticky' => true, 'mobile' => 'menu'],
        'pills' => ['name' => 'Soft pills', 'description' => 'Rounded link highlights on a soft surface.', 'layout' => 'standard', 'background' => 'surface', 'link_style' => 'pill', 'sticky' => true, 'mobile' => 'menu'],
        'editorial' => ['name' => 'Editorial', 'description' => 'Centered, borderless and scrolls with the page.', 'layout' => 'centered', 'background' => 'transparent', 'link_style' => 'underline', 'sticky' => false, 'mobile' => 'wrap'],
        'minimal' => ['name' => 'Minimal menu', 'description' => 'Just the logo and a menu button.', 'layout' => 'minimal', 'background' => 'transparent', 'link_style' => 'plain', 'sticky' => false, 'mobile' => 'menu'],
    ];

    /**
     * The stored settings with every value checked; unknown values fall back to the defaults.
     *
     * @param array<string,mixed> $design
     * @return array{preset:string,layout:string,background:string,link_style:string,sticky:bool,mobile:string,cta:array{text:string,url:string}}
     */
    public static function resolve(array $design): array
    {
        $stored = (array) ($design['navigation'] ?? []);
        $pick = fn(string $key, array $options): string => isset($options[(string) ($stored[$key] ?? '')]) ? (string) $stored[$key] : self::DEFAULTS[$key];
        $cta = (array) ($stored['cta'] ?? []);

        return [
            'preset' => is_string($stored['preset'] ?? null) && isset(self::PRESETS[$stored['preset']]) ? $stored['preset'] : '',
            'layout' => $pick('layout', self::LAYOUTS),
            'background' => $pick('background', self::BACKGROUNDS),
            'link_style' => $pick('link_style', self::LINK_STYLES),
            'sticky' => array_key_exists('sticky', $stored) ? (bool) $stored['sticky'] : true,
            'mobile' => $pick('mobile', self::MOBILE),
            'cta' => ['text' => trim((string) ($cta['text'] ?? '')), 'url' => trim((string) ($cta['url'] ?? ''))],
        ];
    }

    /**
     * Settings for a preset, ready to store in design.navigation.
     *
     * @param array{text:string,url:string}|null $keepButton a button to keep instead of the preset's suggestion
     * @return array<string,mixed>
     */
    public static function preset(string $id, ?array $keepButton = null): array
    {
        $preset = self::PRESETS[$id] ?? throw new \InvalidArgumentException("Unknown navigation preset: {$id}");
        $button = $keepButton !== null && trim($keepButton['text']) !== '' ? $keepButton : ($preset['cta'] ?? ['text' => '', 'url' => '']);

        return ['preset' => $id, 'layout' => $preset['layout'], 'background' => $preset['background'], 'link_style' => $preset['link_style'], 'sticky' => $preset['sticky'], 'mobile' => $preset['mobile'], 'cta' => $button];
    }

    /** @param array<string,mixed> $design */
    public static function headerClass(array $design): string
    {
        $s = self::resolve($design);

        return 'pc-header pc-nav-' . $s['layout'] . ' pc-nav-bg-' . $s['background'] . ' pc-nav-links-' . $s['link_style'] . ' pc-nav-mobile-' . $s['mobile'] . ($s['sticky'] ? '' : ' pc-nav-static');
    }

    public static function toggle(): string
    {
        return '<button type="button" class="pc-nav-toggle" data-pc-menu-toggle aria-expanded="false" aria-label="Menu"><span></span><span></span><span></span></button>';
    }

    /**
     * The header button, or '' when none is set.
     *
     * @param array<string,mixed> $design
     * @param callable(string):string $href turns the stored link into the href for this output
     */
    public static function button(array $design, callable $href): string
    {
        $cta = self::resolve($design)['cta'];
        if ($cta['text'] === '') {
            return '';
        }
        $e = fn(string $value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<a class="pc-button pc-nav-cta" href="' . $e($href($cta['url'] !== '' ? $cta['url'] : '#')) . '">' . $e($cta['text']) . '</a>';
    }

    /**
     * Cart and checkout icons for shops (settings.ecommerce.enabled), or '' for other sites.
     *
     * @param array<string,mixed> $settings
     * @param callable(string):string $href turns a page path into the href for this output
     * @param string $count what the item count shows (a number, or a PageCarton placeholder)
     * @param callable(string):string|null $wrapCart wraps the cart link, e.g. in a PageCarton cart widget
     */
    public static function shopIcons(array $settings, callable $href, string $count = '0', ?callable $wrapCart = null): string
    {
        if (empty($settings['ecommerce']['enabled'])) {
            return '';
        }
        $e = fn(string $value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $cartIcon = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="17" cy="20" r="1.4" fill="currentColor"/></svg>';
        $checkoutIcon = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 10.5h18M7 15h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
        $cart = '<a class="pc-header-icon pc-cart-link" href="' . $e($href('/cart')) . '" aria-label="Cart">' . $cartIcon . '<span class="pc-cart-count" data-pc-cart-count>' . $e($count) . '</span><span class="pc-icon-label">Cart</span></a>';

        return '<div class="pc-header-actions"><a class="pc-header-icon" href="' . $e($href('/checkout')) . '" aria-label="Checkout" title="Checkout">' . $checkoutIcon . '<span class="pc-icon-label">Checkout</span></a>' . ($wrapCart ? $wrapCart($cart) : $cart) . '</div>';
    }

    /** @return array<string,mixed> presets and options for the editor */
    public static function catalog(): array
    {
        $options = fn(array $values) => array_map(fn($value, $label) => ['value' => $value, 'label' => $label], array_keys($values), $values);
        $presets = [];
        foreach (self::PRESETS as $id => $preset) {
            $presets[] = ['id' => $id] + $preset + ['cta' => $preset['cta'] ?? null];
        }

        return ['presets' => $presets, 'layouts' => $options(self::LAYOUTS), 'backgrounds' => $options(self::BACKGROUNDS), 'link_styles' => $options(self::LINK_STYLES), 'mobile' => $options(self::MOBILE), 'defaults' => self::DEFAULTS];
    }

    public static function css(): string
    {
        return '.pc-header{color:var(--pc-text)}.pc-header .container{justify-content:flex-start;position:relative}.pc-header nav{display:flex;align-items:center;gap:24px;flex-wrap:wrap;margin-left:auto}.pc-header nav>a{color:inherit;text-decoration:none;font-weight:600}.pc-header nav a{color:inherit}.pc-header .site-logo{color:inherit}.pc-nav-bg-light .site-logo,.pc-nav-bg-surface .site-logo{color:var(--pc-secondary)}'
            . '.pc-nav-cta{padding:10px 18px;white-space:nowrap}.pc-nav-toggle{display:none;flex-direction:column;justify-content:center;gap:5px;width:44px;height:44px;margin-left:auto;padding:11px;border:1px solid color-mix(in srgb,currentColor 25%,transparent);border-radius:10px;background:transparent;color:inherit;cursor:pointer}.pc-nav-toggle span{display:block;height:2px;background:currentColor;border-radius:2px}'
            . '.pc-nav-static{position:relative}'
            . '.pc-header-actions{display:flex;align-items:center;gap:6px;margin-left:4px}.pc-header-actions widget{display:contents}.pc-header-icon{position:relative;display:grid;place-items:center;width:44px;height:44px;border-radius:50%;color:inherit;text-decoration:none;transition:background .2s}.pc-header-icon:hover{background:color-mix(in srgb,currentColor 10%,transparent)}.pc-header-icon:focus-visible{outline:3px solid var(--pc-primary);outline-offset:2px}.pc-icon-label{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}.pc-cart-count{position:absolute;top:3px;right:1px;display:grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:99px;background:var(--pc-primary);color:#fff;font-size:.7rem;font-weight:800;line-height:1;box-shadow:0 0 0 2px var(--pc-bg)}.pc-cart-count:empty,.pc-cart-count[hidden]{display:none}.pc-nav-bg-primary .pc-cart-count{background:#fff;color:var(--pc-primary)}'
            . '.pc-nav-centered .container{flex-direction:column;justify-content:center;gap:12px;padding:20px 0}.pc-nav-centered nav{margin:0;justify-content:center}'
            . '.pc-nav-split .container{display:grid;grid-template-columns:1fr auto 1fr}.pc-nav-split nav{margin:0}.pc-nav-split .pc-nav-cta{justify-self:end}'
            . '.pc-nav-minimal .pc-nav-toggle{display:inline-flex}.pc-nav-minimal .pc-nav-cta{order:2}.pc-nav-minimal nav{display:none}.pc-nav-minimal.is-open nav{display:flex;position:absolute;top:100%;right:0;z-index:20;min-width:240px;flex-direction:column;align-items:flex-start;gap:14px;padding:22px 26px;background:var(--pc-bg);color:var(--pc-text);border-radius:0 0 14px 14px;box-shadow:0 24px 50px #0f172a26}.pc-nav-minimal.is-open nav ul{flex-direction:column;align-items:flex-start}'
            . '.pc-nav-bg-surface{background:var(--pc-surface)}.pc-nav-bg-dark{background:var(--pc-secondary);color:#fff;border-bottom-color:transparent}.pc-nav-bg-primary{background:var(--pc-primary);color:#fff;border-bottom-color:transparent}.pc-nav-bg-primary .pc-nav-cta{background:#fff;color:var(--pc-primary)}.pc-nav-bg-dark .site-logo,.pc-nav-bg-primary .site-logo{color:#fff}.pc-nav-bg-primary nav li.active>a{color:#fff}.pc-nav-bg-transparent{background:transparent;backdrop-filter:none;border-bottom-color:transparent}'
            . '.pc-nav-links-underline nav a{text-decoration:none;padding:4px 0}.pc-nav-links-underline nav a:hover,.pc-nav-links-underline nav li.active>a{text-decoration:underline;text-decoration-thickness:2px;text-underline-offset:7px}.pc-nav-links-pill nav{gap:6px}.pc-nav-links-pill nav a{padding:8px 15px;border-radius:999px}.pc-nav-links-pill nav a:hover,.pc-nav-links-pill nav li.active>a{background:color-mix(in srgb,var(--pc-primary) 14%,transparent);color:var(--pc-primary)}.pc-nav-links-caps nav a{text-transform:uppercase;letter-spacing:.1em;font-size:.78rem}'
            . '@media(max-width:760px){.pc-nav-mobile-menu .container{flex-direction:row!important;flex-wrap:wrap;align-items:center;gap:12px}.pc-nav-mobile-menu .pc-nav-toggle{display:inline-flex}.pc-nav-mobile-menu nav{display:none;width:100%;margin:0}.pc-nav-mobile-menu.is-open nav{display:flex;position:static;flex-direction:column;align-items:flex-start;box-shadow:none;padding:8px 0 16px;background:transparent;color:inherit}.pc-nav-mobile-menu nav ul{flex-direction:column;align-items:flex-start}.pc-nav-mobile-menu .pc-nav-cta{display:none}.pc-header-actions{order:1;margin-left:auto}.pc-nav-mobile-menu .pc-nav-toggle{order:2;margin-left:0}.pc-nav-mobile-menu nav{order:3}.pc-nav-split .container{display:flex}.pc-nav-centered.pc-nav-mobile-menu .container{justify-content:space-between}}';
    }
}
