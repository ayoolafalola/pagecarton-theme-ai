<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Smoke checks that key editor features stay wired up until browser tests replace them. */
final class EditorUiTest extends TestCase
{
    private static string $html;

    private static string $script;

    public static function setUpBeforeClass(): void
    {
        self::$html = (string) file_get_contents(__DIR__ . '/../../public/editor.html');
        self::$script = (string) file_get_contents(__DIR__ . '/../../public/editor.js');
    }

    public function testProvidesASectionLibraryAndInteractiveLayoutActions(): void
    {
        foreach (['id="add-section"', 'data-type="hero"', 'data-display="carousel"', 'data-display="slideshow"'] as $expected) {
            self::assertStringContainsString($expected, self::$html);
        }
        self::assertStringContainsString('Make carousel', self::$script);
        self::assertStringContainsString('Make slideshow', self::$script);
    }

    public function testSuggestsThemeIdsAndAllowsInferredOrganizationNames(): void
    {
        self::assertDoesNotMatchRegularExpression('/id="new-id"[^>]*\brequired\b/', self::$html);
        self::assertDoesNotMatchRegularExpression('/id="new-name"[^>]*\brequired\b/', self::$html);
        self::assertStringContainsString('generated automatically', self::$html);
        self::assertStringContainsString('generatedThemeId', self::$script);
        self::assertStringContainsString('generatedSiteName', self::$script);
    }

    public function testOffersAConfirmedThemeDeletion(): void
    {
        self::assertStringContainsString('id="delete-theme"', self::$html);
        self::assertMatchesRegularExpression("/method:\\s*'DELETE'/", self::$script);
        self::assertStringContainsString('cannot be undone', self::$script);
    }

    public function testProvidesManualAiAssistedAndResponsiveDesignControls(): void
    {
        foreach (['Design workspace', 'ai-suggest', 'design-preview', 'preview-modes'] as $expected) {
            self::assertStringContainsString($expected, self::$script);
        }
    }

    public function testProvidesHoverControlsFullSectionEditingAndAssetUploads(): void
    {
        foreach (['Edit full section', 'pc-editor-tools', 'uploadInspectorAsset', 'Duplicate'] as $expected) {
            self::assertStringContainsString($expected, self::$script);
        }
    }
}
