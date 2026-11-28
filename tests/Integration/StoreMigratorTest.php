<?php

declare(strict_types=1);

namespace PageCarton\Tests\Integration;

use PageCarton\Application\ThemeService;
use PageCarton\Http\Studio;
use PageCarton\Persistence\JsonThemeStore;
use PageCarton\Persistence\SqliteThemeStore;
use PageCarton\Persistence\StoreMigrator;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class StoreMigratorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = Fixtures::tempDir('pagecarton-migrate');
        $json = new ThemeService(new JsonThemeStore($this->root));
        $json->create('acme', Fixtures::theme());
        for ($i = 2; $i <= 25; $i++) {
            $json->apply('acme', [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => "Heading {$i}"]]);
        }
        $json->undo('acme');
        $json->create('second', Fixtures::baseTheme());
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->root);
    }

    public function testCopiesEveryVersionAndPointerExactly(): void
    {
        $from = new JsonThemeStore($this->root);
        $to = SqliteThemeStore::open($this->root . '/studio.sqlite');
        $report = (new StoreMigrator())->migrate($from, $to);

        self::assertSame(['themes' => 2, 'versions' => 26, 'skipped' => []], $report);
        for ($version = 1; $version <= 25; $version++) {
            self::assertSame(SqliteThemeStore::hash($from->version('acme', $version)), SqliteThemeStore::hash($to->version('acme', $version)), "version {$version}");
        }
        self::assertSame(24, $to->load('acme')->theme['version'], 'the undone version stays undone');
        self::assertSame('Heading 25', $to->redo('acme')->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testStoresOperationsInsteadOfSnapshotsWhenReplayMatches(): void
    {
        $to = SqliteThemeStore::open($this->root . '/studio.sqlite');
        (new StoreMigrator())->migrate(new JsonThemeStore($this->root), $to);
        $snapshots = (int) $to->pdo()->query("SELECT COUNT(*) FROM versions WHERE theme_id = 'acme' AND snapshot IS NOT NULL")->fetchColumn();

        self::assertSame(2, $snapshots, 'version 1 plus one periodic snapshot');
    }

    public function testRunningTwiceSkipsThemesAlreadyMigrated(): void
    {
        $to = SqliteThemeStore::open($this->root . '/studio.sqlite');
        (new StoreMigrator())->migrate(new JsonThemeStore($this->root), $to);

        self::assertSame(['acme', 'second'], (new StoreMigrator())->migrate(new JsonThemeStore($this->root), $to)['skipped']);
    }

    public function testTheStudioMigratesOnFirstStart(): void
    {
        $store = Studio::store($this->root, ['STUDIO_STORAGE' => 'sqlite']);

        self::assertInstanceOf(SqliteThemeStore::class, $store);
        self::assertCount(2, $store->list());
        self::assertInstanceOf(JsonThemeStore::class, Studio::store($this->root, ['STUDIO_STORAGE' => 'json']));
    }
}
