<?php

declare(strict_types=1);

namespace PageCarton\Templates;

use PageCarton\Theme\ThemeState;

final class ReadyMadeTemplateCatalog
{
    public function list(): array
    {
        return [
            ['id' => 'commerce-modern','category' => 'ecommerce','name' => 'Modern Marketplace','description' => 'A clean, flexible storefront for general retail and growing product catalogues.','accent' => '#2563eb','background' => '#eff6ff','pages' => 6],
            ['id' => 'commerce-boutique','category' => 'ecommerce','name' => 'Luxe Boutique','description' => 'An editorial, premium shop for fashion, beauty, jewellery and curated goods.','accent' => '#a16207','background' => '#fffbeb','pages' => 6],
            ['id' => 'commerce-bold','category' => 'ecommerce','name' => 'Bold Retail','description' => 'A high-energy conversion-focused store for launches, gadgets and popular products.','accent' => '#e11d48','background' => '#fff1f2','pages' => 6],
        ];
    }

    public function create(string $templateId, string $themeId, string $siteName, string $description = ''): ThemeState
    {
        $definition = match ($templateId) {
            'commerce-modern' => $this->modern(),
            'commerce-boutique' => $this->boutique(),
            'commerce-bold' => $this->bold(),
            default => throw new \InvalidArgumentException("Unknown ready-made template: {$templateId}"),
        };
        $definition['theme']['name'] = $themeId;
        if (trim($siteName) !== '') {
            $definition['site']['name'] = trim($siteName);
        }
        if (trim($description) !== '') {
            $definition['site']['description'] = trim($description);
        }
        return ThemeState::fromArray($definition);
    }

    private function modern(): array
    {
        return $this->store(
            'Modern Marketplace',
            'Everything you need, delivered with confidence.',
            ['primary' => '#2563eb','secondary' => '#0f172a','background' => '#ffffff','surface' => '#eff6ff','text' => '#172033','muted' => '#64748b'],
            'Inter',
            'Inter',
            12,
            ['heading' => 'Better products for everyday life','description' => 'Discover reliable favourites, new arrivals and useful essentials selected for modern living.','button' => ['text' => 'Shop the collection','url' => '/shop']],
            ['heading' => 'Why customers choose us','content' => 'Thoughtfully selected products, transparent pricing, secure checkout and helpful support—from browsing to delivery.'],
            'carousel-peek',
            '.pc-product-card{transition:transform .2s,box-shadow .2s}.pc-product-card:hover{transform:translateY(-6px);box-shadow:0 24px 60px #0f172a1a}.pc-header{box-shadow:0 8px 30px #0f172a0a}',
        );
    }

    private function boutique(): array
    {
        return $this->store(
            'Luxe Boutique',
            'Considered pieces for a beautifully individual life.',
            ['primary' => '#a16207','secondary' => '#292524','background' => '#fffdf8','surface' => '#f5efe3','text' => '#292524','muted' => '#78716c'],
            'Georgia',
            'Inter',
            0,
            ['heading' => 'Timeless pieces, thoughtfully chosen','description' => 'Explore a refined edit of distinctive essentials designed to be loved beyond the season.','button' => ['text' => 'Discover the edit','url' => '/shop']],
            ['heading' => 'The art of thoughtful selection','content' => 'We favour enduring design, considered materials and pieces with a story. Every collection is chosen to feel personal and lasting.'],
            'slideshow-cinematic',
            '.pc-hero{min-height:82vh}.pc-hero-content{max-width:720px}.pc-card{border-radius:0;box-shadow:none;border-color:#a1620730}.pc-product-card .pc-card-image{border-radius:0}.pc-header nav a{font-family:Georgia,serif;font-weight:400}.pc-section{letter-spacing:.01em}',
        );
    }

    private function bold(): array
    {
        return $this->store(
            'Bold Retail',
            'Big finds. Fast checkout. Zero fuss.',
            ['primary' => '#e11d48','secondary' => '#18181b','background' => '#ffffff','surface' => '#fff1f2','text' => '#18181b','muted' => '#71717a'],
            'Poppins',
            'Inter',
            24,
            ['heading' => 'The products everyone is talking about','description' => 'Shop trending picks, limited drops and serious value before they are gone.','button' => ['text' => 'Shop what is hot','url' => '/shop']],
            ['heading' => 'Built for fast, confident shopping','content' => 'Clear product choices, up-front pricing, secure checkout and customer support when you need it.'],
            'carousel-coverflow',
            '.pc-hero{background:linear-gradient(125deg,#18181b 0 48%,#e11d48 48% 100%);color:#fff}.pc-hero p{color:#ffe4e6}.pc-button{text-transform:uppercase;letter-spacing:.05em}.pc-card{border:2px solid #18181b;box-shadow:8px 8px 0 #18181b}.pc-product-card:hover{transform:translate(-3px,-3px);box-shadow:12px 12px 0 #e11d48}',
        );
    }

    private function store(
        string $name,
        string $description,
        array $colors,
        string $headingFont,
        string $bodyFont,
        int $radius,
        array $hero,
        array $story,
        string $featuredStyle,
        string $customCss,
    ): array {
        $section = fn(string $id, string $type, array $props, ?string $variant = null) => array_filter(['id' => $id,'type' => $type,'variant' => $variant,'props' => $props,'children' => []], fn($value) => $value !== null);
        $page = fn(string $id, string $title, array $sections) => ['id' => $id,'path' => $id === 'home' ? '/' : '/' . $id,'title' => $title,'description' => '','settings' => [],'sections' => $sections];
        $pages = [
            $page('home', 'Home', [
                $section('home_hero', 'hero', $hero, 'centered'),
                $section('home_categories', 'category-list', ['heading' => 'Shop by category','columns' => 3,'page_size' => 6,'show_image' => true,'image_width' => 600,'image_height' => 400]),
                $section('home_products', 'collection', ['heading' => 'Featured products','post_type' => 'product','columns' => 3,'page_size' => 6,'show_image' => true,'style' => $featuredStyle,'autoplay' => true,'interval' => 4500]),
                $section('home_story', 'text', $story),
                $section('home_cta', 'cta', ['heading' => 'Find your next favourite','text' => 'Browse the full collection and discover something made for you.','button' => ['text' => 'Explore all products','url' => '/shop']]),
            ]),
            $page('shop', 'Shop', [
                $section('shop_hero', 'hero', ['heading' => 'Shop the collection','description' => 'Browse new arrivals, customer favourites and products chosen for quality.'], 'centered'),
                $section('shop_products', 'collection', ['heading' => 'All products','post_type' => 'product','columns' => 4,'page_size' => 16,'show_image' => true,'style' => 'product-shop']),
                $section('shop_help', 'cta', ['heading' => 'Need help choosing?','text' => 'Our team can help you find the right product.','button' => ['text' => 'Contact us','url' => '/contact']]),
            ]),
            $page('about', 'About', [
                $section('about_hero', 'hero', ['heading' => 'A store built around better choices','description' => $description], 'centered'),
                $section('about_story', 'text', ['heading' => 'Our story','content' => 'We created this shop to make good products easier to discover and easier to buy. We work to offer dependable quality, fair value and a straightforward experience.']),
                $section('about_values', 'text', ['heading' => 'What matters to us','content' => 'Quality products. Honest information. Secure shopping. Helpful service. Those principles guide every part of the customer experience.']),
            ]),
            $page('cart', 'Cart', [
                $section('cart_summary', 'cart', ['heading' => 'Your shopping cart','empty_text' => 'Your cart is currently empty.','checkout_text' => 'Proceed to checkout']),
                $section('cart_help', 'text', ['heading' => 'Secure shopping','content' => 'Your order details are handled securely. Review your items before continuing to checkout.']),
            ]),
            $page('checkout', 'Checkout', [
                $section('checkout_hero', 'hero', ['heading' => 'Complete your order','description' => 'Review your shopping cart and continue to the secure PageCarton checkout.'], 'centered'),
                $section('checkout_action', 'cta', ['heading' => 'Ready to check out?','text' => 'Confirm your products in the cart before completing payment.','button' => ['text' => 'Review my cart','url' => '/cart']]),
            ]),
            $page('contact', 'Contact', [
                $section('contact_hero', 'hero', ['heading' => 'We are here to help','description' => 'Questions about a product, delivery or an order? Get in touch with our team.'], 'centered'),
                $section('contact_details', 'text', ['heading' => 'Customer care','content' => 'Email hello@example.com or call +234 800 000 0000. Support is available Monday to Saturday, 9am–6pm.']),
                $section('contact_cta', 'cta', ['heading' => 'Prefer to keep shopping?','text' => 'Browse our full range of products.','button' => ['text' => 'Return to shop','url' => '/shop']]),
            ]),
        ];
        return [
            'theme' => ['name' => 'ready-made-store','version' => 1,'engine_version' => '1.0.0','template' => 'ecommerce'],
            'site' => ['name' => $name,'description' => $description,'language' => 'en','locale' => 'en-NG'],
            'settings' => ['ecommerce' => ['enabled' => true,'currency' => 'NGN'],'post_viewer' => true,'post_viewer_types' => ['product'],'footer' => ['text' => '© ' . $name . '. All rights reserved.','columns' => [['title' => 'Shop','content' => 'Products · New arrivals · Cart'],['title' => 'Help','content' => 'Contact · Delivery · Returns'],['title' => 'Secure checkout','content' => 'Safe payments powered by PageCarton']]]],
            'design' => ['colors' => $colors,'typography' => ['heading' => $headingFont,'body' => $bodyFont],'layout' => ['max_width' => 1180,'section_spacing' => 88],'buttons' => ['radius' => $radius,'padding_y' => 14,'padding_x' => 24],'custom_css' => $customCss],
            'navigation' => [['label' => 'Home','path' => '/'],['label' => 'Shop','path' => '/shop'],['label' => 'About','path' => '/about'],['label' => 'Contact','path' => '/contact'],['label' => 'Cart','path' => '/cart']],
            'assets' => [],'content' => [],'pages' => $pages,
        ];
    }
}
