<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\PageCarton\Installation\InstallationVerifier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\PageCarton\PageCartonValidator;
use PageCarton\PageCarton\TemplateRules;
use PageCarton\PageCarton\WidgetRegistry;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeComponent;
use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;
use PHPUnit\Framework\TestCase;

final class PageCartonExportTest extends TestCase
{
    /** @var array<string,string> */
    private static array $files;

    public static function setUpBeforeClass(): void
    {
        self::$files = (new PageCartonCompiler())->compile(Fixtures::theme());
    }

    /** @return array<string,string> */
    private function compileWith(callable $change): array
    {
        $theme = Fixtures::theme();
        $change($theme);

        return (new PageCartonCompiler())->compile($theme);
    }

    private function collection(ThemeState $theme): ThemeComponent
    {
        return $theme->findComponent('services', 'services_01');
    }

    public function testExportsLegacyCollectionPostTypeAliases(): void
    {
        $files = $this->compileWith(fn(ThemeState $t) => $this->collection($t)->props['post_type'] = 'post');

        self::assertStringContainsString('"article_types":"blog-post"', $files['services.html']);
    }

    public function testDefaultsEmptyCollectionContentTypesDuringExport(): void
    {
        $files = $this->compileWith(fn(ThemeState $t) => $this->collection($t)->props['post_type'] = '');

        self::assertStringContainsString('"article_types":"service"', $files['services.html']);
    }

    public function testProvidesCuratedPresentationStylesForEveryStandardPostType(): void
    {
        $catalog = (new CollectionStyleRegistry())->catalog();

        self::assertGreaterThanOrEqual(20, count($catalog['styles']));
        self::assertCount(12, $catalog['recommended']);
        foreach ($catalog['recommended'] as $styles) {
            self::assertThat(count($styles), self::logicalAnd(self::greaterThanOrEqual(3), self::lessThanOrEqual(5)));
        }
        self::assertCount(5, array_filter($catalog['styles'], fn($style) => $style['mode'] === 'slideshow'));
    }

    public function testExportsInteractiveCarouselsWithStyleSpecificImageSizes(): void
    {
        $files = $this->compileWith(function (ThemeState $t): void {
            $this->collection($t)->props['display'] = 'carousel';
            $this->collection($t)->props['show_image'] = true;
        });

        foreach (['data-pc-interactive="carousel"', 'data-pc-previous', 'data-pc-track', '"add_a_new_post":4', '{{{document_url_uri}}}?width=600&amp;height=420'] as $expected) {
            self::assertStringContainsString($expected, $files['services.html']);
        }
        self::assertStringNotContainsString('{{{cover_photo}}}', $files['services.html']);
        self::assertStringContainsString('[data-pc-interactive]', $files['assets/js/script.js']);
    }

    public function testExportsDynamicCategoryListingsWithSizedImages(): void
    {
        $files = $this->compileWith(function (ThemeState $t): void {
            $t->pages[0]->sections[] = ThemeComponent::fromArray(['id' => 'home_categories', 'type' => 'category-list', 'props' => ['heading' => 'Browse Categories', 'columns' => 3, 'page_size' => 6, 'show_image' => true, 'image_width' => 200, 'image_height' => 300]]);
        });

        self::assertStringContainsString('Application_Category_ShowAll', $files['index.html']);
        self::assertStringContainsString('{{{category_label}}}', $files['index.html']);
        self::assertStringContainsString('{{{document_url_uri}}}?width=200&amp;height=300', $files['index.html']);
    }

    public function testExportsCategoryAwareCollectionParametersAndModuleRoutes(): void
    {
        $files = $this->compileWith(fn(ThemeState $t) => $this->collection($t)->props['category'] = ['dynamic' => true, 'offset' => 0]);
        $settings = json_decode($files['pagesettings'], true);

        self::assertStringContainsString('"allow_dynamic_category_selection":true', $files['services.html']);
        self::assertStringContainsString('"pc_module_url_values_category_offset":0', $files['services.html']);
        self::assertSame('module', $settings['/services']['page_options'][0] ?? null);
        self::assertArrayHasKey('/services/category', $settings);
    }

    public function testCompilesEveryHtmlPageAsARootLevelFile(): void
    {
        foreach (['template.html', 'pagesettings', 'services.html', 'assets/css/style.css', 'default-layout.html', 'post-viewer.html', 'post-viewer-service.html'] as $name) {
            self::assertArrayHasKey($name, self::$files);
        }
        foreach (['default-layout/index.html', 'post-viewer/index.html', 'post-viewer-service/index.html'] as $name) {
            self::assertArrayNotHasKey($name, self::$files);
        }
    }

    public function testKeepsTheNativeAllSectionsAnchorCompletelyEmpty(): void
    {
        self::assertMatchesRegularExpression('/<section\s+data-pc-all-sections="1"\s+data-pc-section-name="template-section-1">\s*<\/section>/', self::$files['template.html']);
    }

    public function testUsesBlankSlotsMatchingTheLargestPageAsTheTemplateSchematic(): void
    {
        $rules = new TemplateRules();

        self::assertCount(2, $rules->rootEditableSections(self::$files['template.html']));
        self::assertFalse($rules->hasNestedEditableSections(self::$files['template.html']));
        self::assertStringNotContainsString('data-pc-id=', self::$files['template.html']);
    }

    public function testKeepsEveryEditablePageSectionDirectlyInTheBodyRoot(): void
    {
        $rules = new TemplateRules();

        self::assertCount(2, $rules->rootEditableSections(self::$files['index.html']));
        self::assertCount(1, $rules->rootEditableSections(self::$files['services.html']));
        self::assertStringNotContainsString('<main>', self::$files['index.html']);
    }

    public function testAdaptsCollectionsToWidgetsInsideNamedSections(): void
    {
        self::assertStringContainsString('<widget>', self::$files['services.html']);
        self::assertStringContainsString('"add_a_new_post":3', self::$files['services.html']);
        self::assertMatchesRegularExpression('/<section[^>]+data-pc-section-name="services_01"[^>]*>.*<widget>/s', self::$files['services.html']);
        self::assertStringContainsString('data-pc-section-name="hero_01"', self::$files['index.html']);
    }

    public function testLetsPageCartonResolvePostViewerArticleUrls(): void
    {
        self::assertMatchesRegularExpression('/<section[^>]+data-pc-section-name="post-viewer-service"[^>]*>.*<widget>/s', self::$files['post-viewer-service.html']);
        self::assertStringNotContainsString('"article_url"', self::$files['post-viewer-service.html']);
    }

    public function testHardcodesThemePagesAndAppendsPageCartonMenuWidgets(): void
    {
        $index = self::$files['index.html'];

        self::assertStringNotContainsString('data-pc-menu-ignore="1"', $index);
        foreach (['href="index.html" class="nav-link"', 'href="services.html" class="nav-link"', '"class":"Ayoola_Menu"', '/img/logo.png?height=58'] as $expected) {
            self::assertStringContainsString($expected, $index);
        }
    }

    public function testUsesMenuIgnoreOnlyWhenNavigationIsFullyHardcoded(): void
    {
        $files = $this->compileWith(fn(ThemeState $t) => $t->settings['navigation'] = ['dynamic_menu' => false]);

        self::assertStringContainsString('data-pc-menu-ignore="1"', $files['index.html']);
        self::assertStringNotContainsString('"class":"Ayoola_Menu"', $files['index.html']);
        self::assertStringContainsString('href="index.html" class="nav-link"', $files['index.html']);
    }

    public function testFormatsHtmlAndUsesFlatInternalLinks(): void
    {
        self::assertStringContainsString("\n  <head>", self::$files['services.html']);
        self::assertStringContainsString('href="index.html"', self::$files['services.html']);
    }

    public function testProducesSortedFlattenedExportMetadata(): void
    {
        $export = (new PageCartonCompiler())->export(Fixtures::theme());

        self::assertSame('test', $export['theme_name']);
        self::assertSame('assets/css/style.css', $export['files'][0]['name']);
        self::assertArrayHasKey('kind', $export['files'][0]);
        self::assertArrayHasKey('content_type', $export['files'][0]);
    }

    public function testReusesIdenticalHeaderAndFooterAcrossPages(): void
    {
        $block = fn(string $html, string $tag): string => preg_match('#<' . $tag . '\b.*?</' . $tag . '>#s', $html, $match) ? $match[0] : '';

        self::assertSame($block(self::$files['index.html'], 'header'), $block(self::$files['services.html'], 'header'));
        self::assertSame($block(self::$files['index.html'], 'footer'), $block(self::$files['services.html'], 'footer'));
    }

    public function testRejectsNestedHtmlPagePaths(): void
    {
        $files = self::$files;
        $files['nested/page.html'] = $files['index.html'];

        self::assertFalse((new PageCartonValidator())->validateFiles($files)->isValid());
    }

    public function testRejectsContentInsideTheAllSectionsTemplateAnchor(): void
    {
        $files = self::$files;
        $files['template.html'] = str_replace('</section>', '<p>Do not duplicate this</p></section>', $files['template.html']);

        self::assertFalse((new PageCartonValidator())->validateFiles($files)->isValid());
    }

    public function testRejectsMenuIgnoreWhenNavigationContainsAWidget(): void
    {
        $files = self::$files;
        $files['index.html'] = str_replace('role="navigation"', 'role="navigation" data-pc-menu-ignore="1"', $files['index.html']);

        self::assertFalse((new PageCartonValidator())->validateFiles($files)->isValid());
    }

    public function testPackagesADeterministicZipThatPassesPreflight(): void
    {
        $dir = Fixtures::tempDir('pagecarton-zip');
        try {
            (new PageCartonCompiler())->writeZip(Fixtures::theme(), $dir . '/a.zip');
            (new PageCartonCompiler())->writeZip(Fixtures::theme(), $dir . '/b.zip');
            $zip = new \ZipArchive();
            $zip->open($dir . '/a.zip');
            $hasTemplate = $zip->locateName('template.html') !== false;
            $hasIndex = $zip->locateName('index.html') !== false;
            $zip->close();

            self::assertTrue($hasTemplate && $hasIndex, 'ZIP contains template.html and index.html');
            self::assertSame(hash_file('sha256', $dir . '/a.zip'), hash_file('sha256', $dir . '/b.zip'));
            self::assertTrue((new InstallationVerifier())->verifyArchive($dir . '/a.zip')->passed());
        } finally {
            Fixtures::removeDir($dir);
        }
    }

    public function testVerifiesAPageCartonInstallationWidgetCatalog(): void
    {
        $widgets = implode(' ', array_keys((new WidgetRegistry())->all()));
        $verifier = new InstallationVerifier(transport: fn(string $url) => ['status' => 200, 'body' => str_contains($url, 'list_all_widgets') ? $widgets : 'PageCarton']);

        self::assertTrue($verifier->verifyInstallation('http://pagecarton.test')->passed());
    }

    public function testExportsProductGridsSizedImagesPricesAndCarts(): void
    {
        $files = $this->compileWith(function (ThemeState $t): void {
            $t->pages[] = ThemePage::fromArray(['id' => 'shop', 'path' => '/shop', 'title' => 'Shop', 'sections' => [
                ['id' => 'products_01', 'type' => 'product-grid', 'props' => ['heading' => 'Products', 'columns' => 3, 'page_size' => 12, 'show_image' => true, 'show_price' => true]],
                ['id' => 'cart_01', 'type' => 'cart', 'props' => ['heading' => 'Cart', 'checkout_text' => 'Checkout']],
            ]]);
        });

        foreach (['"article_types":"product"', 'Application_Subscription_Cart', 'item_price_with_currency', '{{{document_url_uri}}}?width=600&amp;height=700'] as $expected) {
            self::assertStringContainsString($expected, $files['shop.html']);
        }
    }
}
