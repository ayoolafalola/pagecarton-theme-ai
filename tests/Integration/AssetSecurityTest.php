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

/** Theme data never holds a server path, so no client, template or AI response can make the studio read an arbitrary file. */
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
    private function legacyAsset(string $path): array
    {
        return ['type' => 'image', 'src' => 'assets/media/logo.png', 'storage_path' => $path, 'mime_type' => 'image/png', 'alt' => ''];
    }

    /** @param array<string,mixed> $asset */
    private function themeWithLogo(array $asset): ThemeState
    {
        $data = Fixtures::theme()->toArray();
        $data['assets'] = ['logo' => $asset];
        $data['design']['brand']['logo'] = 'asset:logo';

        return ThemeState::fromArray($data);
    }

    /** @return array<string,mixed> */
    private function storedAsset(): array
    {
        return $this->assets->import('logo', Fixtures::pixelPng($this->root . '/pixel.png'), 'Acme logo');
    }

    public function testImportStoresFilesByContentHashWithoutServerPaths(): void
    {
        $asset = $this->storedAsset();

        self::assertSame($asset['sha256'] . '.png', $asset['file']);
        self::assertSame('assets/media/logo.png', $asset['src']);
        self::assertArrayNotHasKey('storage_path', $asset);
        self::assertNotNull($this->assets->pathOf($asset['file']));
    }

    public function testPathOfRefusesNamesThatLeaveTheStore(): void
    {
        foreach (['../secret.txt', '..', '/etc/hosts', 'a/b.png', 'secret.txt', '', '.htaccess'] as $name) {
            self::assertNull($this->assets->pathOf($name), $name);
        }
    }

    public function testLegacyStoragePathsKeepOnlyTheirBaseName(): void
    {
        $theme = $this->themeWithLogo($this->legacyAsset($this->secret));

        self::assertArrayNotHasKey('storage_path', $theme->assets['logo']);
        self::assertSame('secret.txt', $theme->assets['logo']['file']);
        self::assertNull($this->assets->pathOf('secret.txt'));
    }

    public function testPreviewsLinkStoredFilesInsteadOfReadingThem(): void
    {
        $stored = $this->storedAsset();
        $html = (new EditorRenderer())->renderPage($this->themeWithLogo($stored), 'home');

        self::assertStringContainsString('src="/media/' . $stored['file'] . '"', $html);
        self::assertStringNotContainsString('base64', $html);
    }

    public function testNeverExposesFilesFromOutsideTheStoreInPreviews(): void
    {
        $theme = $this->themeWithLogo($this->legacyAsset($this->secret));
        $secret = (string) file_get_contents($this->secret);

        foreach ([(new EditorRenderer())->renderPage($theme, 'home'), (new Html5Compiler(assets: $this->assets))->preview($theme, 'home', 'evil')] as $html) {
            self::assertStringNotContainsString($secret, $html);
            self::assertStringNotContainsString(base64_encode($secret), $html);
        }
    }

    public function testStandaloneHtmlExportLinksAssetsByTheirExportPath(): void
    {
        $files = (new Html5Compiler(assets: $this->assets))->compile($this->themeWithLogo($this->storedAsset()));

        self::assertStringContainsString('src="assets/media/logo.png"', $files['index.html']);
        self::assertStringNotContainsString('"/media/', $files['index.html']);
        self::assertArrayHasKey('assets/media/logo.png', $files);
    }

    public function testRejectsThemesWhoseAssetsNameFilesOutsideTheStore(): void
    {
        $evil = $this->themeWithLogo($this->legacyAsset($this->secret));

        foreach ([new ThemeService($this->repository, $this->versions, assets: $this->assets), new ThemeService($this->repository, $this->versions)] as $service) {
            try {
                $service->create('evil', $evil->copy());
                self::fail('Expected the theme to be rejected.');
            } catch (\InvalidArgumentException) {
            }
        }
        self::assertFalse($this->repository->exists('evil'));
    }

    public function testRejectsOperationsThatSetAServerPath(): void
    {
        $service = new ThemeService($this->repository, $this->versions, assets: $this->assets);
        $service->create('guarded', Fixtures::theme());

        foreach ([$this->legacyAsset($this->secret), ['type' => 'image', 'src' => 'x.png', 'file' => '../secret.txt']] as $asset) {
            try {
                $service->apply('guarded', [['op' => 'update', 'target' => 'assets.logo', 'value' => $asset]]);
                self::fail('Expected the operation to be rejected.');
            } catch (\InvalidArgumentException) {
            }
        }
        self::assertSame([], $service->load('guarded')->assets);
    }

    public function testAcceptsAssetsImportedByTheStore(): void
    {
        $service = new ThemeService($this->repository, $this->versions, assets: $this->assets);
        $service->create('guarded', Fixtures::theme());
        $stored = $this->storedAsset();
        $service->apply('guarded', [['op' => 'update', 'target' => 'assets.logo', 'value' => $stored]]);

        self::assertSame($stored['file'], $service->load('guarded')->assets['logo']['file']);
    }
}
