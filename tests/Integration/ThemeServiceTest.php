<?php

declare(strict_types=1);

namespace PageCarton\Tests\Integration;

use PageCarton\AI\ThemeEditor;
use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\JsonThemeRepository;
use PageCarton\Persistence\VersionStore;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class ThemeServiceTest extends TestCase
{
    private string $root;

    private JsonThemeRepository $repository;

    private ThemeService $service;

    protected function setUp(): void
    {
        $this->root = Fixtures::tempDir('pagecarton-store');
        $this->repository = new JsonThemeRepository($this->root . '/themes');
        $this->service = new ThemeService($this->repository, new VersionStore($this->root . '/versions'));
        $this->service->create('acme', Fixtures::theme());
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->root);
    }

    public function testListsSavedThemesForTheCreationInterface(): void
    {
        $list = $this->service->list();

        self::assertSame('acme', $list[0]['id']);
        self::assertCount(2, $list[0]['pages']);
    }

    public function testPersistsVersionsWithUndoAndRedo(): void
    {
        $this->service->apply('acme', [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Version two']]);

        self::assertSame(2, $this->repository->load('acme')->theme['version']);
        self::assertSame('Changed', $this->service->undo('acme')->findComponent('home', 'hero_01')->props['heading']);
        self::assertSame('Version two', $this->service->redo('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testPersistsValidatedAiOperationsAsOneVersion(): void
    {
        $this->service->apply('acme', [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Version two']]);
        $client = Fixtures::aiClient(Fixtures::operationsJson([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value_json' => '"AI heading"', 'after' => null]]));
        $result = $this->service->applyAI('acme', new ThemeEditor($client), 'Change it again', 'home', 'hero_01');

        self::assertSame(3, $result['theme']->theme['version']);
        self::assertSame('AI heading', $this->repository->load('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testImportsAndExportsValidatedBinaryAssets(): void
    {
        $assets = new AssetManager($this->root . '/assets');
        $theme = Fixtures::theme();
        $theme->assets['logo'] = $assets->import('logo', Fixtures::pixelPng($this->root . '/pixel.png'), 'Acme logo');
        $export = (new PageCartonCompiler(assets: $assets))->export($theme);
        $record = array_values(array_filter($export['files'], fn($file) => $file['name'] === 'assets/media/logo.png'))[0] ?? null;

        self::assertNotNull($record);
        self::assertSame('base64', $record['content_type']);
        self::assertNotFalse(base64_decode($record['content'], true));
    }

    public function testDeletesAThemeAndItsHistoryWhileRetainingUploadedAssets(): void
    {
        $assets = new AssetManager($this->root . '/assets');
        $stored = $assets->import('logo', Fixtures::pixelPng($this->root . '/pixel.png'));
        $this->service->delete('acme');

        self::assertFalse($this->repository->exists('acme'));
        self::assertDirectoryDoesNotExist($this->root . '/versions/acme');
        self::assertNotNull($assets->pathOf($stored['file']));
    }
}
