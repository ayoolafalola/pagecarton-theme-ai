<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Operations\OperationApplier;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;
use PHPUnit\Framework\TestCase;

final class EditorRenderingTest extends TestCase
{
    private function render(ThemeState $theme, string $page): string
    {
        return (new EditorRenderer())->renderPage($theme, $page);
    }

    public function testRendersEditorSelectionAttributes(): void
    {
        self::assertStringContainsString('data-pc-id="hero_01"', $this->render(Fixtures::theme(), 'home'));
    }

    public function testDoesNotInventPhotoPreviewsForStaticSectionsWithoutSelectedImages(): void
    {
        $html = $this->render(Fixtures::theme(), 'home');

        self::assertStringNotContainsString('Recommended hero photo preview', $html);
        self::assertDoesNotMatchRegularExpression('/data-pc-id="hero_01"[^>]*>.*pc-card-image/s', $html);
    }

    public function testRendersCompleteDesignCssInsideLivePreviews(): void
    {
        $html = $this->render(Fixtures::theme(), 'home');

        self::assertStringContainsString('<style>', $html);
        self::assertStringContainsString('--pc-primary:#123456', $html);
        self::assertStringContainsString('.pc-hero', $html);
    }

    public function testRendersRepresentativeCollectionCardsWithoutRedundantLabelsByDefault(): void
    {
        $html = $this->render(Fixtures::theme(), 'services');

        self::assertStringContainsString('Sample Service 1', $html);
        self::assertStringContainsString('pc-grid', $html);
        self::assertStringNotContainsString('<span class="pc-eyebrow">', $html);
        self::assertStringNotContainsString('<span class="pc-dynamic-badge">', $html);
    }

    public function testRemovesCollectionHeadingMarkupWhenTitleAndLabelsAreEmpty(): void
    {
        $theme = Fixtures::theme();
        $theme->findComponent('services', 'services_01')->props['heading'] = '';
        $html = $this->render($theme, 'services');

        self::assertStringNotContainsString('<div class="pc-collection-heading">', $html);
        self::assertStringNotContainsString('<h2></h2>', $html);
    }

    public function testUsesBundledStockPhotosForSlideshowPreviews(): void
    {
        $theme = Fixtures::theme();
        $theme->findComponent('services', 'services_01')->props['style'] = 'slideshow-cinematic';
        $html = $this->render($theme, 'services');

        self::assertStringContainsString('/assets/demo/meeting.jpg', $html, 'services preview with team photos');
        self::assertStringContainsString('pc-style-slideshow-cinematic', $html);
    }

    public function testCategoryAndProductPreviewsShowDemoPhotos(): void
    {
        $theme = Fixtures::theme();
        $theme->findPage('home')->sections[] = \PageCarton\Theme\ThemeComponent::fromArray(['id' => 'cats', 'type' => 'category-list', 'props' => ['heading' => 'Categories', 'show_image' => true, 'preview_photos' => ['grocery.jpg'], 'preview_titles' => ['Fresh produce']]]);
        $theme->findPage('home')->sections[] = \PageCarton\Theme\ThemeComponent::fromArray(['id' => 'goods', 'type' => 'product-grid', 'props' => ['heading' => 'Products']]);
        $html = $this->render($theme, 'home');

        self::assertStringContainsString('src="/assets/demo/grocery.jpg" alt="Fresh produce"', $html);
        self::assertStringContainsString('<h3>Fresh produce</h3>', $html);
        self::assertStringContainsString('src="/assets/demo/watch.jpg"', $html, 'product grids preview with product photos');
        self::assertStringNotContainsString('Category image', $html);

        $theme->findComponent('home', 'cats')->props['show_image'] = false;
        self::assertStringNotContainsString('grocery.jpg', $this->render($theme, 'home'));
    }

    public function testCollectionPreviewsUseTheirOwnPhotosAndTitles(): void
    {
        $theme = Fixtures::theme();
        $theme->findComponent('services', 'services_01')->props['style'] = 'cards-image';
        $theme->findComponent('services', 'services_01')->props['preview_photos'] = ['coffee.jpg', '../../etc/passwd'];
        $theme->findComponent('services', 'services_01')->props['preview_titles'] = ['Barista training'];
        $html = $this->render($theme, 'services');

        self::assertStringContainsString('/assets/demo/coffee.jpg', $html);
        self::assertStringNotContainsString('passwd', $html, 'only library photos are used');
        self::assertStringContainsString('<h3>Barista training</h3>', $html);
    }

    public function testRendersOptionalCollectionLabelsOnlyWhenPopulated(): void
    {
        $theme = Fixtures::theme();
        $theme->findComponent('services', 'services_01')->props['style_label'] = 'Customer stories';
        $theme->findComponent('services', 'services_01')->props['content_label'] = 'Featured';
        $html = $this->render($theme, 'services');

        self::assertStringContainsString('<span class="pc-eyebrow">Customer stories</span>', $html);
        self::assertStringContainsString('<span class="pc-dynamic-badge">Featured</span>', $html);
    }

    public function testRendersGuardedCustomHtmlComponents(): void
    {
        $theme = $this->themeWithHtml('<div class="notice"><strong>Safe HTML</strong></div>');

        self::assertStringContainsString('<strong>Safe HTML</strong>', $this->render($theme, 'home'));
    }

    public function testBlocksExecutableHtmlContent(): void
    {
        $theme = $this->themeWithHtml('<script>alert(1)</script>');

        $this->expectException(\InvalidArgumentException::class);
        $this->render($theme, 'home');
    }

    public function testRendersSideBySideSectionColumnWidths(): void
    {
        $theme = Fixtures::theme();
        $theme->findComponent('home', 'hero_01')->props['_layout'] = ['columns' => 6];

        self::assertStringContainsString('pc-col-6', $this->render($theme, 'home'));
    }

    public function testRendersGlobalSectionLevelAndGuardedCustomStyles(): void
    {
        $theme = Fixtures::theme();
        $theme->design['layout'] = ['max_width' => 1280, 'section_spacing' => 120];
        $theme->design['buttons'] = ['radius' => 24];
        $theme->design['custom_css'] = '.pc-header{box-shadow:none}';
        $theme->findComponent('home', 'hero_01')->props['_style'] = ['alignment' => 'center', 'spacing' => 'compact', 'background' => '#fef3c7'];
        $html = $this->render($theme, 'home');

        foreach (['--pc-width:1280px', '--pc-radius:24px', 'data-spacing="compact"', '--pc-section-bg:#fef3c7', '.pc-header{box-shadow:none}'] as $expected) {
            self::assertStringContainsString($expected, $html);
        }
    }

    public function testRejectsUnsafeCustomCssBeforeSaveOrExport(): void
    {
        $theme = Fixtures::theme();
        $theme->design['custom_css'] = '@import "https://unsafe.test/style.css"';

        self::assertFalse((new ThemeValidator())->validate($theme)->isValid());
    }

    private function themeWithHtml(string $html): ThemeState
    {
        $theme = Fixtures::theme();
        (new OperationApplier())->apply($theme, ['op' => 'add', 'target' => 'home.sections', 'value' => ['id' => 'custom_html', 'type' => 'html', 'props' => ['html' => '<p>placeholder</p>']]]);
        $theme->findComponent('home', 'custom_html')->props['html'] = $html;

        return $theme;
    }
}
