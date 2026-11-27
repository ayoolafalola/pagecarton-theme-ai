<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\AI\AIAuditLogger;
use PageCarton\AI\ThemeEditor;
use PageCarton\AI\ThemeGenerator;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeState;
use PHPUnit\Framework\TestCase;

final class AIEditingTest extends TestCase
{
    /** @param list<array<string,mixed>> $operations */
    private function edit(array $operations, string $instruction, ?string $page = null, ?string $component = null, ?ThemeState $theme = null): ThemeState
    {
        $theme ??= Fixtures::theme();
        (new ThemeEditor(Fixtures::aiClient(Fixtures::operationsJson($operations))))->edit($theme, $instruction, $page, $component);

        return $theme;
    }

    /** @param array<string,mixed> $value */
    private static function op(string $op, string $target, string|array $value): array
    {
        return ['op' => $op, 'target' => $target, 'value_json' => is_array($value) ? json_encode($value, JSON_THROW_ON_ERROR) : $value, 'after' => null];
    }

    public function testUsesStrictResponsesApiStructuredOutput(): void
    {
        $captured = null;
        $client = Fixtures::aiClient(Fixtures::operationsJson([self::op('replace', 'home.hero_01.props.heading', '"AI heading"')]), $captured);
        $theme = Fixtures::theme();
        (new ThemeEditor($client))->edit($theme, 'Change the heading', 'home', 'hero_01');

        self::assertSame('AI heading', $theme->findComponent('home', 'hero_01')->props['heading']);
        self::assertTrue($captured['text']['format']['strict']);
        self::assertSame('json_schema', $captured['text']['format']['type']);
    }

    public function testAcceptsSafePlainTextReplacementValues(): void
    {
        $theme = $this->edit([self::op('replace', 'home.hero_01.props.heading', 'A heading without JSON quotes')], 'Change heading', 'home', 'hero_01');

        self::assertSame('A heading without JSON quotes', $theme->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testAppliesPlainTextEditsToSiteMetadata(): void
    {
        $theme = Fixtures::theme();
        $theme->site['description'] = 'Original description';
        $this->edit([self::op('replace', 'site.description', 'A better company description')], 'Improve the site description', theme: $theme);

        self::assertSame('A better company description', $theme->site['description']);
    }

    public function testNormalizesAlternateTargetFormatsAndIgnoresUnknownComponents(): void
    {
        $theme = $this->edit([
            self::op('update', '/site/description', 'Premium description'),
            self::op('update', 'page.title', 'Premium Home'),
            self::op('add', 'components.hero.properties.button', ['text' => 'Start', 'url' => '/services']),
            self::op('update', 'components.missing.properties.heading', 'Ignore me'),
        ], 'Make it premium', 'home');

        self::assertSame('Premium description', $theme->site['description']);
        self::assertSame('Premium Home', $theme->findPage('home')->title);
        self::assertSame('Start', $theme->findComponent('home', 'hero_01')->props['button']['text']);
    }

    public function testAddsCompleteAiGeneratedPagesAndLinksThemInNavigation(): void
    {
        $theme = $this->edit([self::op('add', 'page.about-us', ['id' => 'about-us', 'path' => '/about-us', 'title' => 'About Us', 'components' => [['id' => 'hero', 'type' => 'hero'], ['id' => 'text', 'type' => 'text']]])], 'Add an about page', 'home');
        $page = $theme->findPage('about-us');

        self::assertNotNull($page);
        self::assertCount(2, $page->sections);
        self::assertSame('about-us_hero', $page->sections[0]->id);
        self::assertSame('About Us', $page->sections[0]->props['heading']);
        self::assertContains(['label' => 'About Us', 'path' => '/about-us'], $theme->navigation);
    }

    public function testRecoversAPageObjectFollowedByStrayJsonCharacters(): void
    {
        $page = '{"id":"contact","path":"/contact","title":"Contact","sections":[{"id":"text","type":"text","props":{"content":"Contact us"}}]}},{';
        $theme = $this->edit([self::op('add', 'pages.contact', $page)], 'Add contact', 'home');

        self::assertNotNull($theme->findPage('contact'));
    }

    public function testKeepsValidPageOperationsWhenAnotherValueIsTruncated(): void
    {
        $theme = $this->edit([
            self::op('add', 'pages.about', ['id' => 'about', 'path' => '/about', 'title' => 'About', 'sections' => []]),
            self::op('add', 'pages.contact', '{"id":"contact","sections":[{'),
        ], 'Add pages', 'home');

        self::assertNotNull($theme->findPage('about'));
        self::assertNull($theme->findPage('contact'));
    }

    public function testIgnoresUnregisteredSectionsAndNormalizesExistingPageAdditions(): void
    {
        $theme = $this->edit([
            self::op('add', 'pages.contact', ['id' => 'contact', 'path' => '/contact', 'title' => 'Contact', 'sections' => [['id' => 'intro', 'type' => 'text', 'props' => ['content' => 'Contact us']], ['id' => 'form', 'type' => 'form', 'props' => new \stdClass()]]]),
            self::op('add', 'pages.home.sections', '[{"id":"preview","type":"collection","props":{"post_type":"service"}}]'),
        ], 'Add pages', 'home');

        self::assertCount(1, $theme->findPage('contact')->sections);
        self::assertSame('text', $theme->findPage('contact')->sections[0]->type);
        self::assertNotNull($theme->findComponent('home', 'preview'));
    }

    public function testRecordsInspectableAiRequestsWithoutCredentials(): void
    {
        $dir = Fixtures::tempDir('pagecarton-ai-logs');
        try {
            $logger = new AIAuditLogger($dir);
            $client = Fixtures::aiClient(Fixtures::operationsJson([self::op('replace', 'home.hero_01.props.heading', 'Logged')]), logger: $logger, key: 'secret-test-key');
            (new ThemeEditor($client))->edit(Fixtures::theme(), 'Log this edit', 'home', 'hero_01');
            $logs = $logger->list();
            $detail = $logger->get($logs[0]['id']);

            self::assertCount(1, $logs);
            self::assertSame('succeeded', $detail['status']);
            self::assertSame('Log this edit', $detail['request']['instruction']);
            self::assertStringNotContainsString('secret-test-key', (string) file_get_contents($dir . '/' . $logs[0]['id'] . '.json'));
        } finally {
            Fixtures::removeDir($dir);
        }
    }

    /** @return array<string,mixed> */
    private static function creationPayload(): array
    {
        return [
            'theme' => ['name' => 'ai-created', 'version' => 1, 'engine_version' => '1.0.0'],
            'site' => ['name' => 'AI Created', 'description' => 'Generated site', 'language' => 'en', 'locale' => 'en-NG'],
            'settings_json' => '{}',
            'design_json' => '{"colors":{"primary":"#123456"}}',
            'navigation' => [['label' => 'Home', 'path' => '/']],
            'assets_json' => '{}',
            'content_json' => '{}',
            'pages' => [[
                'id' => 'home',
                'path' => '/',
                'title' => 'Home',
                'description' => '',
                'settings_json' => '{}',
                'sections' => [['id' => 'hero_01', 'type' => 'hero', 'variant' => 'centered', 'content_ref' => null, 'props_json' => '{"heading":"Created correctly","description":"Generated","button":{"text":"Start","url":"/"}}']],
            ]],
        ];
    }

    public function testNormalizesAiCreationOutputIntoACompleteThemeState(): void
    {
        $theme = (new ThemeGenerator(Fixtures::aiClient(json_encode(self::creationPayload(), JSON_THROW_ON_ERROR))))->generate('Create a site');

        self::assertSame('ai-created', $theme->theme['name']);
        self::assertSame('Created correctly', $theme->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testCreatesRealPagesForEveryInternalNavigationLink(): void
    {
        $payload = self::creationPayload();
        $payload['navigation'] = [['label' => 'Home', 'path' => '/'], ['label' => 'About', 'path' => '/about'], ['label' => 'Contact', 'path' => '/contact']];
        $theme = (new ThemeGenerator(Fixtures::aiClient(json_encode($payload, JSON_THROW_ON_ERROR))))->generate('Create a multi-page site');

        self::assertNotNull($theme->findPage('about'));
        self::assertNotNull($theme->findPage('contact'));
        self::assertCount(3, $theme->pages);
    }
}
