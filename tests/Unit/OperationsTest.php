<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Components\ComponentRegistry;
use PageCarton\Context\ContextManager;
use PageCarton\Operations\OperationApplier;
use PageCarton\Tests\Support\Fixtures;
use PageCarton\Theme\ThemeHistory;
use PageCarton\Validation\ThemeValidator;
use PHPUnit\Framework\TestCase;

final class OperationsTest extends TestCase
{
    private OperationApplier $applier;

    protected function setUp(): void
    {
        $this->applier = new OperationApplier();
    }

    public function testLoadsTheContextSpecificationWithTheLatestExportConstraints(): void
    {
        $spec = json_decode((string) file_get_contents(__DIR__ . '/../../context/pagecarton/pagecarton-themes-context.json'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('1.0.11', $spec['spec_metadata']['effective_version'] ?? '');
        self::assertStringContainsString('largest page', $spec['core_governance']['template_content_anchor']['layout_note'] ?? '');
        self::assertStringContainsString('completely empty', $spec['core_governance']['template_content_anchor']['rule'] ?? '');
        self::assertContains('WIDGET_MUST_BE_INSIDE_SECTION_CONTAINER', $spec['widget_embedding_instructions']['widget_section_wrapping_rule']['ai_enforcement_rules'] ?? []);
        self::assertStringContainsString('single-level', $spec['theme_output_enforcement']['rules']['html_page_paths'] ?? '');
    }

    public function testValidatesACompleteTheme(): void
    {
        self::assertTrue((new ThemeValidator())->validate(Fixtures::baseTheme())->isValid());
    }

    public function testAppliesReplace(): void
    {
        $theme = Fixtures::baseTheme();
        $this->applier->apply($theme, ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Changed']);

        self::assertSame('Changed', $theme->findComponent('home', 'hero_01')->props['heading']);
    }

    public function testInsertsASectionAtTheSelectedPosition(): void
    {
        $theme = Fixtures::baseTheme();
        $this->applier->apply($theme, ['op' => 'add', 'target' => 'home.sections', 'after' => '__first__', 'value' => ['id' => 'intro_01', 'type' => 'text', 'props' => ['content' => 'Intro']]]);

        self::assertSame('intro_01', $theme->findPage('home')->sections[0]->id);
    }

    public function testRemovesASelectedSection(): void
    {
        $theme = Fixtures::baseTheme();
        $this->applier->apply($theme, ['op' => 'remove', 'target' => 'home.text_01']);

        self::assertNull($theme->findComponent('home', 'text_01'));
    }

    public function testMovesComponents(): void
    {
        $theme = Fixtures::baseTheme();
        $this->applier->apply($theme, ['op' => 'move', 'target' => 'home.text_01', 'after' => '__first__']);

        self::assertSame('text_01', $theme->findPage('home')->sections[0]->id);
    }

    public function testAppliesOperationBatchesAtomically(): void
    {
        $theme = Fixtures::theme();
        $before = $theme->toJson();

        $thrown = false;
        try {
            $this->applier->applyMany($theme, [
                ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Temporary'],
                ['op' => 'remove', 'target' => 'home.missing'],
            ]);
        } catch (\Throwable) {
            $thrown = true;
        }

        self::assertTrue($thrown, 'A batch with an invalid operation must throw.');
        self::assertSame($before, $theme->toJson());
    }

    public function testUpdatesNavigationAsStructuredThemeData(): void
    {
        $theme = Fixtures::theme();
        $this->applier->apply($theme, ['op' => 'update', 'target' => 'navigation.all', 'value' => [['label' => 'Start', 'path' => '/']]]);

        self::assertSame('Start', $theme->navigation[0]['label']);
    }

    public function testSelectsCompactModularEditContext(): void
    {
        $context = (new ContextManager(new ComponentRegistry()))->forEdit(Fixtures::theme(), 'home', 'hero_01');

        self::assertArrayHasKey('selected_component', $context);
        self::assertArrayHasKey('component_schema', $context);
        self::assertArrayHasKey('core', $context['target_rules']);
        self::assertArrayNotHasKey('assets', $context);
    }

    public function testSupportsInMemoryUndoAndRedo(): void
    {
        $theme = Fixtures::theme();
        $history = new ThemeHistory();
        $history->commit($theme);
        $theme->site['name'] = 'Changed';
        $history->commit($theme);

        self::assertSame('Acme', $history->undo()->site['name']);
        self::assertSame('Changed', $history->redo()->site['name']);
    }
}
