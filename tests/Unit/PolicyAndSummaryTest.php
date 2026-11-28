<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Application\OperationSummarizer;
use PageCarton\Application\Policy\ComponentDesignPolicy;
use PageCarton\Application\Policy\FullEditPolicy;
use PageCarton\Application\Policy\StyleOnlyPolicy;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PolicyAndSummaryTest extends TestCase
{
    /** @return iterable<string,array{string,bool,bool}> target, style-only allows, component design allows */
    public static function targets(): iterable
    {
        yield 'design token' => ['design.colors.primary', true, false];
        yield 'section variant' => ['home.hero_01.variant', true, true];
        yield 'section style' => ['home.hero_01.props._style.background', true, true];
        yield 'collection style' => ['home.hero_01.props.style', false, true];
        yield 'columns' => ['home.hero_01.props.columns', false, true];
        yield 'other section style' => ['home.text_01.props._style', true, false];
        yield 'copy' => ['home.hero_01.props.heading', false, false];
        yield 'navigation' => ['navigation.all', false, false];
        yield 'site' => ['site.name', false, false];
        yield 'look-alike prefix' => ['home.hero_01.variantx', false, false];
    }

    #[DataProvider('targets')]
    public function testPoliciesLimitTargets(string $target, bool $style, bool $component): void
    {
        $operation = ['op' => 'update', 'target' => $target, 'value' => 'x'];

        self::assertTrue((new FullEditPolicy())->allows($operation));
        self::assertSame($style, (new StyleOnlyPolicy())->allows($operation), 'style-only');
        self::assertSame($component, (new ComponentDesignPolicy('home', 'hero_01'))->allows($operation), 'component design');
    }

    public function testComponentPolicyNamesTheAllowedStyles(): void
    {
        self::assertStringContainsString('choose props.style from: grid, carousel', (new ComponentDesignPolicy('home', 'x', ['grid', 'carousel']))->guidance());
    }

    /** @return iterable<string,array{array<string,mixed>,string}> */
    public static function operations(): iterable
    {
        yield 'text change' => [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Shop the sale'], 'Home › Hero: heading “Changed” → “Shop the sale”'];
        yield 'new field' => [['op' => 'update', 'target' => 'home.hero_01.props.description', 'value' => 'Hi'], 'Home › Hero: description set to “Hi”'];
        yield 'style flag' => [['op' => 'update', 'target' => 'services.services_01.props.show_image', 'value' => true], 'Services › Collection: show image set to on'];
        yield 'design token' => [['op' => 'update', 'target' => 'design.colors.primary', 'value' => '#000000'], 'Design › colors › primary: “#123456” → “#000000”'];
        yield 'remove section' => [['op' => 'remove', 'target' => 'home.text_01'], 'Remove Home › Text section'];
        yield 'move section' => [['op' => 'move', 'target' => 'home.hero_01', 'after' => '__first__'], 'Move Home › Hero section to the top'];
        yield 'add section' => [['op' => 'add', 'target' => 'home.sections', 'value' => ['type' => 'cta']], 'Add call to action section to Home'];
        yield 'add page' => [['op' => 'add', 'target' => 'pages.about', 'value' => ['title' => 'About us']], 'Add page “About us”'];
        yield 'structured value' => [['op' => 'update', 'target' => 'home.hero_01.props.button', 'value' => ['text' => 'Go']], 'Update Home › Hero: button'];
        yield 'long text' => [['op' => 'update', 'target' => 'site.description', 'value' => str_repeat('word ', 30)], 'Site › description: set to “' . rtrim(mb_substr(str_repeat('word ', 30), 0, 57)) . '…”'];
    }

    /** @param array<string,mixed> $operation */
    #[DataProvider('operations')]
    public function testSummarizesOperations(array $operation, string $expected): void
    {
        self::assertSame($expected, (new OperationSummarizer())->summarize(Fixtures::theme(), $operation));
    }
}
