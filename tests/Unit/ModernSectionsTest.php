<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Components\CollectionCard;
use PageCarton\PageCarton\PageCartonAdapter;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Renderer\InteractiveScriptRenderer;
use PageCarton\Renderer\SliderMarkup;
use PageCarton\Templates\ReadyMadeTemplateCatalog;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemeState;
use PHPUnit\Framework\TestCase;

final class ModernSectionsTest extends TestCase
{
    /** @param array<string,mixed> $props */
    private static function withSection(string $type, array $props, ?string $variant = null): ThemeState
    {
        $theme = Fixtures::theme();
        $theme->findPage('home')->sections[] = ThemeComponent::fromArray(['id' => 'extra_01', 'type' => $type, 'variant' => $variant, 'props' => $props, 'children' => []]);

        return $theme;
    }

    /** The compiled PageCarton files are pretty-printed; this joins the tags back up for comparison. */
    private static function flat(string $html): string
    {
        return (string) preg_replace(['/>\s+/', '/\s+</'], ['>', '<'], $html);
    }

    public function testWrittenTestimonialsShowStarsQuoteAuthorAndInitials(): void
    {
        $theme = self::withSection('collection', ['heading' => 'Reviews', 'post_type' => 'testimonial', 'style' => 'testimonial-quotes', 'items' => [
            ['text' => 'Wonderful service.', 'name' => 'Ada Obi', 'meta' => 'Founder', 'rating' => 4],
        ]]);
        $html = (new EditorRenderer())->renderPage($theme, 'home');

        self::assertStringContainsString('aria-label="Rated 4 out of 5"', $html);
        self::assertSame(4, substr_count($html, '<span class="on">★</span>'));
        self::assertStringContainsString('<blockquote><p>Wonderful service.</p></blockquote>', $html);
        self::assertStringContainsString('<strong>Ada Obi</strong><small>Founder</small>', $html);
        self::assertStringContainsString('pc-avatar-initials" aria-hidden="true">AO</span>', $html);
        self::assertStringNotContainsString('Sample Testimonial', $html);
    }

    public function testPricingPlansHighlightTheFeaturedPlanAndListFeatures(): void
    {
        $theme = self::withSection('collection', ['heading' => 'Plans', 'post_type' => 'pricing', 'style' => 'pricing-plans', 'items' => [
            ['title' => 'Basic', 'meta' => '₦5,000', 'features' => "One\nTwo", 'button_text' => 'Choose', 'button_url' => '/contact'],
            ['title' => 'Pro', 'meta' => '₦9,000', 'featured' => true, 'button_text' => 'Choose Pro', 'button_url' => '/contact'],
        ]]);
        $html = (new EditorRenderer())->renderPage($theme, 'home');

        self::assertStringContainsString('<ul class="pc-features"><li>One</li><li>Two</li></ul>', $html);
        self::assertMatchesRegularExpression('/pc-item-pricing is-featured"><span class="pc-card-badge">Most popular<\/span><h3>Pro<\/h3>/', $html);
        self::assertStringContainsString('<a class="pc-button" href="/contact">Choose Pro</a>', $html);
    }

    public function testMetricsCountUpFromTheirWrittenNumber(): void
    {
        $theme = self::withSection('collection', ['post_type' => 'metric', 'style' => 'metrics-band', 'items' => [['meta' => '12,000+', 'title' => 'Customers']]]);
        $html = (new EditorRenderer())->renderPage($theme, 'home');

        self::assertStringContainsString('<strong class="pc-metric" data-pc-count>12,000+</strong><h3>Customers</h3>', $html);
        self::assertStringContainsString('[data-pc-count]', (new InteractiveScriptRenderer())->render());
    }

    public function testItemLinksCannotRunScript(): void
    {
        self::assertSame('#', CollectionCard::href('javascript:alert(1)'));
        self::assertSame('#', CollectionCard::href(' data:text/html,hi'));
        self::assertSame('/contact', CollectionCard::href('/contact'));
        self::assertSame('tel:+234800', CollectionCard::href('tel:+234800'));
        self::assertSame('https://example.com', CollectionCard::href('https://example.com'));

        $theme = self::withSection('hero', ['heading' => 'Hi', 'button' => ['text' => 'Go', 'url' => 'javascript:alert(1)'], 'secondary_button' => ['text' => 'More', 'url' => '/about']]);
        $html = (new EditorRenderer())->renderPage($theme, 'home');
        self::assertStringContainsString('<div class="pc-actions"><a class="pc-button" href="#">Go</a><a class="pc-button pc-button-secondary" href="/about">More</a></div>', $html);
    }

    public function testFaqUsesNativeDisclosureAndOpensTheFirstAnswer(): void
    {
        $theme = self::withSection('faq', ['heading' => 'FAQ', 'open_first' => true, 'items' => [
            ['title' => 'First?', 'text' => "Para one.\n\nPara two."],
            ['title' => 'Second?', 'text' => 'Answer <b>two</b>'],
        ]], 'two-column');
        $html = (new EditorRenderer())->renderPage($theme, 'home');

        self::assertStringContainsString('<details open><summary>First?</summary><div class="pc-faq-answer"><p>Para one.</p><p>Para two.</p></div></details>', $html);
        self::assertStringContainsString('<details><summary>Second?</summary><div class="pc-faq-answer"><p>Answer &lt;b&gt;two&lt;/b&gt;</p></div></details>', $html);
        self::assertStringContainsString('pc-faq pc-two-column', $html);
    }

    public function testSlidersHaveLabelledArrowsDotsAndAPauseButtonOnlyWhenAutoplaying(): void
    {
        $playing = SliderMarkup::wrap('slideshow', '<div data-pc-track></div>', ['autoplay' => true], 'Offers');
        $still = SliderMarkup::wrap('carousel', '<div data-pc-track></div>', ['autoplay' => false]);

        self::assertStringContainsString('role="region" aria-roledescription="slideshow" aria-label="Offers"', $playing);
        self::assertStringContainsString('aria-label="Previous slide"', $playing);
        self::assertStringContainsString('aria-label="Next slide"', $playing);
        self::assertStringContainsString('data-pc-dots', $playing);
        self::assertStringContainsString('data-pc-pause', $playing);
        self::assertStringNotContainsString('data-pc-pause', $still);
        self::assertSame('<div></div>', SliderMarkup::wrap('grid', '<div></div>', []));
    }

    public function testPageCartonExportKeepsWrittenItemsAndUsesWidgetsForPosts(): void
    {
        $theme = self::withSection('collection', ['heading' => 'Reviews', 'post_type' => 'testimonial', 'style' => 'testimonial-quotes', 'items' => [['text' => 'Great.', 'name' => 'Ada']]]);
        $adapter = new PageCartonAdapter();
        $written = $adapter->renderComponent($theme, $theme->findComponent('home', 'extra_01'));
        $posts = $adapter->renderComponent($theme, $theme->findComponent('services', 'services_01'));

        self::assertStringNotContainsString('<widget>', $written);
        self::assertStringContainsString('data-pc-section-name="extra_01"', $written);
        self::assertStringContainsString('<blockquote><p>Great.</p></blockquote>', $written);
        self::assertStringContainsString('<widget>', $posts);
        self::assertStringContainsString('{{{article_title}}}', $posts);
    }

    public function testEveryTemplateUsesModernSectionsWithRealContent(): void
    {
        $catalog = new ReadyMadeTemplateCatalog();
        foreach ($catalog->list() as $template) {
            $theme = $catalog->create($template['id'], 'check-' . $template['id'], '');
            $files = (new Html5Compiler())->compile($theme);
            $html = implode('', array_filter($files, fn($content, $name) => str_ends_with($name, '.html'), ARRAY_FILTER_USE_BOTH));

            self::assertStringContainsString('pc-button-secondary', $html, "{$template['id']} has a second call to action");
            self::assertStringContainsString('data-pc-count', $html, "{$template['id']} has metrics");
            self::assertStringContainsString('pc-item-testimonial', $html, "{$template['id']} has testimonials");
            self::assertStringContainsString('data-pc-interactive', $html, "{$template['id']} has a carousel or slideshow");
            self::assertStringNotContainsString('Sample Testimonial', $html, "{$template['id']} has written testimonials");
            self::assertStringNotContainsString('Sample Metric', $html, "{$template['id']} has written metrics");
        }
    }

    public function testShopsShowCartAndCheckoutIconsWithACountInTheHeader(): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create('commerce-bold', 'icons', '');
        $editor = (new EditorRenderer())->renderPage($theme, 'home');
        $pagecarton = (new \PageCarton\PageCarton\PageCartonCompiler())->compile($theme)['index.html'];

        self::assertMatchesRegularExpression('#<header[^>]*>.*<a class="pc-header-icon pc-cart-link" href="/cart" aria-label="Cart">.*data-pc-cart-count>0</span>.*</header>#s', $editor);
        self::assertStringContainsString('aria-label="Checkout"', $editor);
        self::assertMatchesRegularExpression('#"class":"Application_Subscription_Cart".*pc-cart-link" href="cart.html".*\{\{\{no_of_distinct_items\}\}\}#s', $pagecarton);
        self::assertStringNotContainsString('pc-cart-link', (new EditorRenderer())->renderPage(Fixtures::theme(), 'home'), 'only shops show a cart');
    }

    public function testProductCardsHaveAddToCartAndSalePrices(): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create('commerce-bold', 'sale', '');
        $editor = (new EditorRenderer())->renderPage($theme, 'shop');
        $pagecarton = self::flat((new \PageCarton\PageCarton\PageCartonCompiler())->compile($theme)['shop.html']);

        self::assertStringContainsString('<div class="pc-product-actions"><a class="pc-button" href="/cart">Add to cart</a>', $editor);
        self::assertStringContainsString('<s class="pc-old-price">₦31,250</s>', $editor);
        self::assertStringContainsString('data-pc-savings="20">−20%</span>', $editor);
        self::assertStringContainsString('<div class="pc-product-actions">{{{button_add_to_cart}}}', $pagecarton);
        self::assertStringContainsString('<s class="pc-old-price">{{{item_old_price}}}</s>', $pagecarton);
        self::assertStringContainsString('data-pc-savings="{{{price_percentage_savings}}}"', $pagecarton);
    }

    public function testTheCartListsItemsAndTheCheckoutPageHoldsPageCartonsCheckout(): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create('commerce-bold', 'cart', '');
        $files = array_map(self::flat(...), (new \PageCarton\PageCarton\PageCartonCompiler())->compile($theme));

        self::assertMatchesRegularExpression('#"class":"Application_Subscription_Cart".*data-pc-cart-items="\{\{\{no_of_distinct_items\}\}\}".*<repeat><div class="pc-cart-row" role="row"><a class="pc-cart-name" role="cell" href="\{\{\{item_link\}\}\}">\{\{\{subscription_label\}\}\}</a>.*\{\{\{delete_url\}\}\}.*</repeat>#s', $files['cart.html']);
        self::assertStringContainsString('<strong>{{{currency}}}{{{grand_total_price}}}</strong>', $files['cart.html']);
        self::assertStringContainsString('href="checkout.html">Proceed to checkout</a>', $files['cart.html']);
        self::assertStringNotContainsString('Application_Subscription_Checkout', $files['cart.html']);
        self::assertStringContainsString('href="#pc-checkout">Enter delivery details</a>', $files['checkout.html']);
        self::assertStringContainsString('<div class="pc-checkout" id="pc-checkout"><h3>Delivery and payment</h3><widget><script type="application/json">{"class":"Application_Subscription_Checkout"}</script></widget>', $files['checkout.html']);

        $editor = (new EditorRenderer())->renderPage($theme, 'cart');
        self::assertStringContainsString('aria-label="Remove Wireless headphones">×</a>', $editor);
        self::assertStringContainsString('<strong>₦58,500</strong>', $editor);
    }

    public function testContactPagesHaveAWorkingForm(): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create('commerce-bold', 'contact', '');
        $pagecarton = self::flat((new \PageCarton\PageCarton\PageCartonCompiler())->compile($theme)['contact.html']);
        $html5 = self::flat((new Html5Compiler())->compile($theme)['contact.html'] ?? '');

        self::assertStringContainsString('<div class="pc-form"><widget><script type="application/json">{"class":"Application_ContactUs_Creator"}</script></widget>', $pagecarton);
        self::assertStringContainsString('<a href="mailto:hello@example.com">hello@example.com</a>', $pagecarton);
        self::assertStringContainsString('<form action="mailto:hello@example.com" method="post" enctype="text/plain">', $html5);
        self::assertStringContainsString('<textarea name="message" rows="5" required></textarea>', $html5);
    }

    public function testTheShopPageCanBeSearched(): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create('commerce-bold', 'search', '');
        $pagecarton = self::flat((new \PageCarton\PageCarton\PageCartonCompiler())->compile($theme)['shop.html']);

        self::assertStringContainsString('<form class="pc-search-form" role="search" action="/search" method="get" data-pc-search>', $pagecarton);
        self::assertStringContainsString('type="search" name="q"', $pagecarton);
        self::assertStringContainsString('[data-pc-search]', (new InteractiveScriptRenderer())->render());
    }

    public function testFormattedPreviewsKeepScriptsIntact(): void
    {
        $html = (new \PageCarton\Renderer\HtmlFormatter())->format('<body><script>if(a<b&&c>d){go()}</script><p>x</p></body>');

        self::assertStringContainsString('<script>if(a<b&&c>d){go()}</script>', $html);
    }
}
