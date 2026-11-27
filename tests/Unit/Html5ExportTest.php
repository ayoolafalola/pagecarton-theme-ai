<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Renderer\Html5Compiler;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeState;
use PHPUnit\Framework\TestCase;

final class Html5ExportTest extends TestCase
{
    private function carouselTheme(): ThemeState
    {
        $theme = Fixtures::theme();
        $collection = $theme->findComponent('services', 'services_01');
        $collection->props['display'] = 'carousel';
        $collection->props['show_image'] = true;

        return $theme;
    }

    public function testExportsACleanStandaloneSiteWithSampleContentAndInteractions(): void
    {
        $files = (new Html5Compiler())->compile($this->carouselTheme());

        foreach (['index.html', 'services.html', 'assets/css/style.css', 'assets/js/script.js'] as $name) {
            self::assertArrayHasKey($name, $files);
        }
        self::assertStringContainsString('href="services.html"', $files['index.html']);
        self::assertStringContainsString('Sample Service 1', $files['services.html']);
        self::assertStringContainsString('data-pc-interactive="carousel"', $files['services.html']);
        self::assertStringNotContainsString('<widget', $files['services.html']);
        self::assertStringNotContainsString('data-pc-id=', $files['services.html']);
    }

    public function testRendersAnInAppPreviewOfTheStandaloneVersion(): void
    {
        $preview = (new Html5Compiler())->preview($this->carouselTheme(), 'services', 'demo');

        self::assertStringContainsString('/api/themes/demo/html-preview/home', $preview);
        self::assertStringContainsString('<style>', $preview);
        self::assertStringContainsString('[data-pc-interactive]', $preview);
    }
}
