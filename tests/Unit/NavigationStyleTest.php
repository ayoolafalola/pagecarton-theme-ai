<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class NavigationStyleTest extends TestCase
{
    public function testDefaultsToTheClassicHeaderForOlderThemes(): void
    {
        self::assertSame('pc-header pc-nav-standard pc-nav-bg-light pc-nav-links-plain pc-nav-mobile-menu', NavigationStyle::headerClass([]));
    }

    public function testOnlyKnownValuesReachTheMarkup(): void
    {
        $design = ['navigation' => ['layout' => '"><script>', 'background' => 'dark', 'link_style' => 'pill', 'sticky' => false, 'mobile' => 'wrap', 'cta' => ['text' => '<b>Go</b>', 'url' => 'javascript:"x"']]];

        self::assertSame('pc-header pc-nav-standard pc-nav-bg-dark pc-nav-links-pill pc-nav-mobile-wrap pc-nav-static', NavigationStyle::headerClass($design));
        $button = NavigationStyle::button($design, fn(string $url) => $url);
        self::assertStringContainsString('&lt;b&gt;Go&lt;/b&gt;', $button);
        self::assertStringNotContainsString('"x"', $button);
    }

    public function testPresetsSuggestAButtonButKeepTheUsersOwn(): void
    {
        self::assertSame(['text' => 'Get started', 'url' => '/contact'], NavigationStyle::preset('split')['cta']);
        self::assertSame(['text' => 'Shop', 'url' => '/shop'], NavigationStyle::preset('split', ['text' => 'Shop', 'url' => '/shop'])['cta']);
        self::assertSame(['text' => 'Shop', 'url' => '/shop'], NavigationStyle::preset('classic', ['text' => 'Shop', 'url' => '/shop'])['cta']);
        self::assertSame('', NavigationStyle::preset('classic')['cta']['text']);

        $this->expectException(\InvalidArgumentException::class);
        NavigationStyle::preset('missing');
    }

    public function testRendersTheHeaderInTheEditorAndBothExports(): void
    {
        $theme = Fixtures::theme();
        $theme->design['navigation'] = NavigationStyle::preset('dark', ['text' => 'Book now', 'url' => '/services']);

        $editor = (new EditorRenderer())->renderPage($theme, $theme->findPage('home'));
        $pagecarton = (new PageCartonCompiler())->compile($theme);
        $html = (new Html5Compiler())->compile($theme);

        $class = 'class="pc-header pc-nav-standard pc-nav-bg-dark';
        self::assertStringContainsString($class, $editor);
        self::assertStringContainsString('data-pc-menu-toggle', $editor);
        self::assertStringContainsString('<a class="pc-button pc-nav-cta" href="/services">Book now</a>', $editor);
        self::assertStringContainsString($class, $pagecarton['template.html']);
        self::assertMatchesRegularExpression('#href="services.html">\s*Book now\s*</a>#', $pagecarton['template.html']);
        self::assertMatchesRegularExpression('#href="services.html">\s*Book now\s*</a>#', $html['index.html']);
        self::assertStringContainsString('.pc-nav-bg-dark{', $pagecarton['assets/css/style.css']);
        self::assertStringContainsString('data-pc-menu-toggle', $pagecarton['assets/js/script.js']);
    }
}
