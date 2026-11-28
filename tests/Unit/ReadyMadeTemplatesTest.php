<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\PageCarton\Installation\InstallationVerifier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Templates\ReadyMadeTemplateCatalog;
use PageCarton\Validation\ThemeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadyMadeTemplatesTest extends TestCase
{
    /** @return iterable<string,array{string}> */
    public static function templates(): iterable
    {
        foreach ((new ReadyMadeTemplateCatalog())->list() as $template) {
            yield $template['name'] => [$template['id']];
        }
    }

    public function testOffersThreeBuiltInEcommerceTemplates(): void
    {
        $templates = (new ReadyMadeTemplateCatalog())->list();

        self::assertCount(3, $templates);
        self::assertCount(3, array_filter($templates, fn($item) => $item['category'] === 'ecommerce'));
    }

    #[DataProvider('templates')]
    public function testCreatesACompleteEditableThemeWithAnInteractiveFeaturedProductsDesign(string $id): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create($id, 'shop-' . $id, 'Demo Store', 'A complete test shop');
        $featured = $theme->findComponent('home', 'home_products');
        $style = (new CollectionStyleRegistry())->get((string) ($featured?->props['style'] ?? ''));

        self::assertTrue((new ThemeValidator())->validate($theme)->isValid());
        self::assertCount(6, $theme->pages);
        foreach (['shop', 'cart', 'checkout'] as $page) {
            self::assertNotNull($theme->findPage($page), "has a {$page} page");
        }
        self::assertSame('category-list', $theme->findComponent('home', 'home_categories')?->type);
        self::assertNotNull($featured);
        self::assertSame('collection', $featured->type);
        self::assertSame('product', $featured->props['post_type']);
        self::assertContains($style['mode'], ['carousel', 'slideshow']);
        self::assertTrue((bool) ($theme->settings['ecommerce']['enabled'] ?? false));
    }

    #[DataProvider('templates')]
    public function testExportsWithoutAdditionalEditing(string $id): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create($id, 'shop-' . $id, 'Demo Store', 'A complete test shop');
        $style = (new CollectionStyleRegistry())->get((string) ($theme->findComponent('home', 'home_products')?->props['style'] ?? ''));
        $files = (new PageCartonCompiler())->compile($theme);

        foreach (['index.html', 'shop.html', 'cart.html', 'checkout.html', 'template.html'] as $name) {
            self::assertArrayHasKey($name, $files);
        }
        self::assertStringContainsString('data-pc-interactive="' . $style['mode'] . '"', $files['index.html']);
    }

    #[DataProvider('templates')]
    public function testExportsAnArchiveThatPassesInstallationPreflight(string $id): void
    {
        $theme = (new ReadyMadeTemplateCatalog())->create($id, 'shop-' . $id, 'Demo Store', 'A complete test shop');
        $zip = tempnam(sys_get_temp_dir(), 'pc-template-') . '.zip';
        try {
            (new PageCartonCompiler())->writeZip($theme, $zip);
            $report = (new InstallationVerifier())->verifyArchive($zip);
            self::assertTrue($report->passed(), json_encode($report, JSON_PRETTY_PRINT) ?: 'preflight failed');
        } finally {
            @unlink($zip);
        }
    }
}
