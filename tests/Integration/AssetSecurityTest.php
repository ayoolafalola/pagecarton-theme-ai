<?php

declare(strict_types=1);

namespace PageCarton\Tests\Integration;

use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\Persistence\JsonThemeRepository;
use PageCarton\Persistence\VersionStore;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeState;
use PHPUnit\Framework\TestCase;

/** An asset's storage_path must never let a client, template or AI response read files outside the asset store. */
final class AssetSecurityTest extends TestCase
{
    private string $root;

    private string $secret;

    private AssetManager $assets;

    private JsonThemeRepository $repository;

    private VersionStore $versions;

    protected function setUp(): void
    {
        $this->root = Fixtures::tempDir('pagecarton-assets');
        $this->secret = $this->root . '/secret.txt';
        file_put_contents($this->secret, 'TOP-SECRET-' . bin2hex(random_bytes(4)));
        $this->assets = new AssetManager($this->root . '/assets');
        $this->repository = new JsonThemeRepository($this->root . '/themes');
        $this->versions = new VersionStore($this->root . '/versions');
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->root);
    }

    /** @return array<string,mixed> */
    private function outsideAsset(): array
    {
        return ['type' => 'image', 'src' => 'assets/media/logo.png', 'storage_path' => $this->secret, 'mime_type' => 'image/png', 'alt' => ''];
    }

    private function themeWithLogo(array $asset): ThemeState
    {
        $theme = Fixtures::theme();
        $theme->assets['logo'] = $asset;
        $theme->design['brand']['logo'] = 'asset:logo';

        return $theme;
    }

    private function storedAsset(): array
    {
        return $this->assets->import('logo', Fixtures::pixelPng($this->root . '/pixel.png'), 'Acme logo');
    }

    public function testNeverInlinesFilesFromOutsideTheAssetStoreInPreviews(): void
    {
        $theme = $this->themeWithLogo($this->outsideAsset());
        $secret = base64_encode((string) file_get_contents($this->secret));

        self::assertStringNotContainsString($secret, (new EditorRenderer(assets: $this->assets))->renderPage($theme, 'home'));
        self::assertStringNotContainsString($secret, (new EditorRenderer())->renderPage($theme, 'home'));
        self::assertStringNotContainsString($secret, (new Html5Compiler(assets: $this->assets))->preview($theme, 'home', 'evil'));
    }

    public function testStillInlinesStoredAssetsInPreviews(): void
    {
        $html = (new EditorRenderer(assets: $this->assets))->renderPage($this->themeWithLogo($this->storedAsset()), 'home');

        self::assertStringContainsString('data:image/png;base64,', $html);
    }

    public function testRejectsThemesWhoseAssetsPointOutsideTheStore(): void
    {
        $evil = $this->themeWithLogo($this->outsideAsset());

        foreach ([new ThemeService($this->repository, $this->versions, assets: $this->assets), new ThemeService($this->repository, $this->versions)] as $service) {
            try {
                $service->create('evil', $evil->copy());
                self::fail('Expected the theme to be rejected.');
            } catch (\InvalidArgumentException) {
            }
        }
        self::assertFalse($this->repository->exists('evil'));
    }

    public function testRejectsOperationsThatPointAssetsOutsideTheStore(): void
    {
        $service = new ThemeService($this->repository, $this->versions, assets: $this->assets);
        $service->create('guarded', Fixtures::theme());

        try {
            $service->apply('guarded', [['op' => 'update', 'target' => 'assets.logo', 'value' => $this->outsideAsset()]]);
            self::fail('Expected the operation to be rejected.');
        } catch (\InvalidArgumentException) {
        }
        self::assertSame([], $service->load('guarded')->assets);
    }

    public function testAcceptsAssetsImportedByTheStore(): void
    {
        $service = new ThemeService($this->repository, $this->versions, assets: $this->assets);
        $service->create('guarded', Fixtures::theme());
        $service->apply('guarded', [['op' => 'update', 'target' => 'assets.logo', 'value' => $this->storedAsset()]]);

        self::assertArrayHasKey('storage_path', $service->load('guarded')->assets['logo']);
    }
}
