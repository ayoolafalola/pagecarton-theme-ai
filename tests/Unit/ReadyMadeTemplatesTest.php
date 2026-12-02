<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Assets\DemoImages;
use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\PageCarton\Installation\InstallationVerifier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Templates\ReadyMadeTemplateCatalog;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadyMadeTemplatesTest extends TestCase
{
    /** @return iterable<string,array{string,string}> */
    public static function templates(): iterable
    {
        foreach ((new ReadyMadeTemplateCatalog())->list() as $template) {
            yield $template['name'] => [$template['id'], $template['category']];
        }
    }

    /** @return iterable<string,array{string,string}> */
    public static function shops(): iterable
    {
        foreach (self::templates() as $name => [$id, $category]) {
            if ($category === 'ecommerce') {
                yield $name => [$id, $category];
            }
        }
    }

    private static function create(string $id): ThemeState
    {
        return (new ReadyMadeTemplateCatalog())->create($id, 'site-' . $id, 'Demo Site', 'A complete test site');
    }

    public function testEveryCategoryOffersAtLeastThreeTemplates(): void
    {
        $catalog = new ReadyMadeTemplateCatalog();
        $byCategory = array_count_values(array_column($catalog->list(), 'category'));

        foreach ($catalog->categories() as $category) {
            self::assertTrue($category['available'], "{$category['name']} has templates");
            self::assertGreaterThanOrEqual(3, $byCategory[$category['id']] ?? 0, "{$category['name']} has at least three templates");
            self::assertSame($byCategory[$category['id']], $category['count']);
        }
        self::assertSame(['ecommerce', 'blog', 'corporate', 'personal', 'landing'], array_column($catalog->categories(), 'id'));
    }

    public function testRejectsAnUnknownTemplate(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ReadyMadeTemplateCatalog())->create('nope', 'x', 'X');
    }

    #[DataProvider('templates')]
    public function testCreatesAValidThemeWithDemoPicturesAndANavigationPreset(string $id, string $category): void
    {
        $theme = self::create($id);
        $listed = array_values(array_filter((new ReadyMadeTemplateCatalog())->list(), fn($item) => $item['id'] === $id))[0];

        self::assertTrue((new ThemeValidator())->validate($theme)->isValid());
        self::assertSame('Demo Site', $theme->site['name']);
        self::assertSame('© Demo Site. All rights reserved.', $theme->settings['footer']['text']);
        self::assertSame($category, $theme->theme['template']);
        self::assertGreaterThanOrEqual(3, count($theme->pages));
        self::assertSame(count($theme->pages), $listed['pages']);
        self::assertArrayHasKey($theme->design['navigation']['preset'], NavigationStyle::PRESETS);
        self::assertTrue(DemoImages::has(basename($listed['image'])), 'the card picture is in the library');

        DemoImages::assertValid($theme->assets);
        self::assertNotSame([], $theme->assets, 'uses at least one demo picture');
        $json = (string) json_encode($theme->pages);
        foreach (array_keys($theme->assets) as $assetId) {
            self::assertStringContainsString('asset:' . $assetId, $json, "asset {$assetId} is used");
        }
        foreach ($theme->pages as $page) {
            foreach ($page->sections as $section) {
                foreach ((array) ($section->props['preview_photos'] ?? []) as $photo) {
                    self::assertTrue(DemoImages::has($photo), "{$section->id} previews a library photo");
                }
                if ($section->type === 'collection') {
                    self::assertArrayHasKey('mode', (new CollectionStyleRegistry())->get((string) $section->props['style']), "{$section->id} uses a known style");
                }
            }
        }
        foreach ($theme->navigation as $link) {
            self::assertTrue(
                $link['path'] === '/' || $theme->findPage(ltrim($link['path'], '/')) !== null,
                "navigation link {$link['path']} has a page",
            );
        }
    }

    #[DataProvider('templates')]
    public function testExportsAnArchiveThatPassesInstallationPreflight(string $id, string $category): void
    {
        $theme = self::create($id);
        $zip = tempnam(sys_get_temp_dir(), 'pc-template-') . '.zip';
        try {
            $files = (new PageCartonCompiler())->compile($theme);
            foreach ($theme->assets as $asset) {
                self::assertArrayHasKey($asset['src'], $files, 'demo pictures are exported');
            }
            self::assertStringContainsString(NavigationStyle::headerClass($theme->design), $files['template.html']);
            (new PageCartonCompiler())->writeZip($theme, $zip);
            $report = (new InstallationVerifier())->verifyArchive($zip);
            self::assertTrue($report->passed(), json_encode($report, JSON_PRETTY_PRINT) ?: 'preflight failed');
        } finally {
            @unlink($zip);
        }
    }

    #[DataProvider('templates')]
    public function testHtml5ExportBundlesOnlyThePhotosItShows(string $id, string $category): void
    {
        $files = (new Html5Compiler())->compile(self::create($id));
        $photos = array_filter(array_keys($files), fn($name) => str_starts_with($name, 'assets/demo/'));
        $html = implode('', array_filter($files, fn($content, $name) => str_ends_with($name, '.html'), ARRAY_FILTER_USE_BOTH));

        self::assertNotSame([], $photos);
        self::assertLessThan(count(DemoImages::LIBRARY), count($photos), 'not the whole library');
        foreach ($photos as $photo) {
            self::assertStringContainsString($photo, $html);
        }
        self::assertStringNotContainsString('src="/assets/demo/', $html, 'standalone pages use relative paths');
        self::assertStringNotContainsString("url('/assets/demo/", $html);
    }

    #[DataProvider('shops')]
    public function testShopsHaveStorePagesAndAnInteractiveFeaturedProductsDesign(string $id, string $category): void
    {
        $theme = self::create($id);
        $featured = $theme->findComponent('home', 'home_products');
        $style = (new CollectionStyleRegistry())->get((string) ($featured?->props['style'] ?? ''));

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

        $files = (new PageCartonCompiler())->compile($theme);
        foreach (['index.html', 'shop.html', 'cart.html', 'checkout.html', 'template.html'] as $name) {
            self::assertArrayHasKey($name, $files);
        }
        self::assertStringContainsString('data-pc-interactive="' . $style['mode'] . '"', $files['index.html']);
    }
}
