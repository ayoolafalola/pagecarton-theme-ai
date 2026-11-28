<?php

declare(strict_types=1);

namespace PageCarton\Tests\Integration;

use PageCarton\AI\ThemeEditor;
use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Application\Exception\VersionConflictException;
use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\JsonThemeStore;
use PageCarton\Persistence\SqliteThemeStore;
use PageCarton\Persistence\ThemeStore;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The same behaviour is required of both stores, so every test runs against each. */
final class ThemeServiceTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = Fixtures::tempDir('pagecarton-store');
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->root);
    }

    /** @return iterable<string,array{string}> */
    public static function stores(): iterable
    {
        yield 'json' => ['json'];
        yield 'sqlite' => ['sqlite'];
    }

    private function store(string $kind): ThemeStore
    {
        return $kind === 'json' ? new JsonThemeStore($this->root) : SqliteThemeStore::open($this->root . '/studio.sqlite');
    }

    private function service(string $kind): ThemeService
    {
        $service = new ThemeService($this->store($kind));
        $service->create('acme', Fixtures::theme());

        return $service;
    }

    /** @return list<array<string,mixed>> */
    private static function heading(string $text): array
    {
        return [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => $text]];
    }

    #[DataProvider('stores')]
    public function testListsSavedThemes(string $kind): void
    {
        $list = $this->service($kind)->list();

        self::assertSame('acme', $list[0]['id']);
        self::assertCount(2, $list[0]['pages']);
        self::assertSame(1, $list[0]['version']);
    }

    #[DataProvider('stores')]
    public function testRefusesToCreateADuplicate(string $kind): void
    {
        $service = $this->service($kind);

        $this->expectException(\InvalidArgumentException::class);
        $service->create('acme', Fixtures::theme());
    }

    #[DataProvider('stores')]
    public function testPersistsVersionsWithUndoAndRedo(string $kind): void
    {
        $service = $this->service($kind);
        $service->apply('acme', self::heading('Version two'));

        self::assertSame(2, $service->load('acme')->theme['version']);
        self::assertSame('Changed', $service->undo('acme')->findComponent('home', 'hero_01')->props['heading']);
        self::assertSame(1, $service->load('acme')->theme['version']);
        self::assertSame('Version two', $service->redo('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    #[DataProvider('stores')]
    public function testCommittingAfterUndoDiscardsTheRedoBranch(string $kind): void
    {
        $service = $this->service($kind);
        $service->apply('acme', self::heading('Two'));
        $service->apply('acme', self::heading('Three'));
        $service->undo('acme');
        $service->apply('acme', self::heading('New three'));

        self::assertCount(3, $service->history('acme'));
        self::assertSame('New three', $service->redo('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    #[DataProvider('stores')]
    public function testRejectsWritesBasedOnAnOutdatedVersion(string $kind): void
    {
        $service = $this->service($kind);
        $service->apply('acme', self::heading('Two'), expectedVersion: 1);

        try {
            $service->apply('acme', self::heading('Stale'), expectedVersion: 1);
            self::fail('Expected a version conflict.');
        } catch (VersionConflictException $conflict) {
            self::assertSame(2, $conflict->currentVersion);
        }
        self::assertSame('Two', $service->load('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    #[DataProvider('stores')]
    public function testRestoresAnyEarlierVersionAsANewVersion(string $kind): void
    {
        $service = $this->service($kind);
        $service->apply('acme', self::heading('Two'));
        $service->apply('acme', self::heading('Three'));
        $restored = $service->restore('acme', 1);

        self::assertSame(4, $restored->theme['version']);
        self::assertSame('Changed', $service->load('acme')->findComponent('home', 'hero_01')->props['heading']);
        self::assertSame(['source' => 'restore', 'restored_version' => 1], $service->history('acme')[3]['meta']);
    }

    #[DataProvider('stores')]
    public function testRecordsWhoMadeEachVersion(string $kind): void
    {
        $service = $this->service($kind);
        $service->apply('acme', self::heading('Two'), meta: ['source' => 'user', 'summary' => 'Renamed hero']);
        $history = $service->history('acme');

        self::assertSame('create', $history[0]['meta']['source']);
        self::assertSame('Renamed hero', $history[1]['meta']['summary']);
        self::assertSame(self::heading('Two'), $history[1]['operations']);
        self::assertTrue($history[1]['current']);
        self::assertFalse($history[0]['current']);
    }

    #[DataProvider('stores')]
    public function testRebuildsEveryVersionExactly(string $kind): void
    {
        $service = $this->service($kind);
        $expected = [1 => 'Changed'];
        for ($i = 2; $i <= SqliteThemeStore::SNAPSHOT_INTERVAL + 5; $i++) {
            $service->apply('acme', self::heading("Version {$i}"));
            $expected[$i] = "Version {$i}";
        }
        foreach ($expected as $version => $heading) {
            $state = $service->version('acme', $version);
            self::assertSame($heading, $state->findComponent('home', 'hero_01')->props['heading']);
            self::assertSame($version, $state->theme['version']);
        }
    }

    #[DataProvider('stores')]
    public function testPersistsValidatedAiOperationsAsOneVersion(string $kind): void
    {
        $service = $this->service($kind);
        $client = Fixtures::aiClient(Fixtures::operationsJson([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value_json' => '"AI heading"', 'after' => null]]));
        $result = $service->applyAI('acme', new ThemeEditor($client), 'Change it', 'home', 'hero_01');

        self::assertSame(2, $result['theme']->theme['version']);
        self::assertSame('AI heading', $service->load('acme')->findComponent('home', 'hero_01')->props['heading']);
        self::assertSame('ai', $service->history('acme')[1]['meta']['source']);
    }

    #[DataProvider('stores')]
    public function testInvalidBatchesLeaveTheThemeUntouched(string $kind): void
    {
        $service = $this->service($kind);

        try {
            $service->apply('acme', [...self::heading('Temp'), ['op' => 'remove', 'target' => 'home.missing']]);
            self::fail('Expected the batch to be rejected.');
        } catch (\InvalidArgumentException|\RuntimeException) {
        }
        self::assertSame(1, $service->load('acme')->theme['version']);
        self::assertCount(1, $service->history('acme'));
    }

    #[DataProvider('stores')]
    public function testDeletesAThemeAndItsHistory(string $kind): void
    {
        $service = $this->service($kind);
        $service->delete('acme');

        self::assertSame([], $service->list());
        $this->expectException(NotFoundException::class);
        $service->load('acme');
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
}
