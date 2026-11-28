<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Html\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlSanitizerTest extends TestCase
{
    /** @return iterable<string,array{string,string}> */
    public static function cases(): iterable
    {
        yield 'keeps safe markup' => ['<div class="notice"><strong>Safe</strong> <a href="/shop">Shop</a></div>', '<div class="notice"><strong>Safe</strong> <a href="/shop">Shop</a></div>'];
        yield 'drops event handlers' => ['<img src="x.png" onerror="alert(1)" alt="x">', '<img src="x.png" alt="x">'];
        yield 'drops javascript links' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'];
        yield 'drops entity-encoded javascript links' => ['<a href="jav&#x09;ascript:alert(1)">x</a>', '<a>x</a>'];
        yield 'drops data urls' => ['<a href="data:text/html,hi">x</a>', '<a>x</a>'];
        yield 'keeps mail and phone links' => ['<a href="mailto:a@b.c">m</a><a href="tel:+1">t</a>', '<a href="mailto:a@b.c">m</a><a href="tel:+1">t</a>'];
        yield 'drops svg with content' => ['<p>a</p><svg><a href="javascript:1">s</a></svg>', '<p>a</p>'];
        yield 'drops forms with content' => ['<form action="/x"><b>in</b></form>ok', 'ok'];
        yield 'drops style elements and attributes' => ['<style>p{}</style><p style="color:red">t</p>', '<p>t</p>'];
        yield 'unwraps unknown elements' => ['<custom-tag>text</custom-tag>', 'text'];
        yield 'drops comments' => ['a<!-- hidden -->b', 'ab'];
        yield 'drops base elements' => ['<base href="//evil.test">x', 'x'];
        yield 'reserves editor data attributes' => ['<p data-pc-id="x" data-note="y">t</p>', '<p data-note="y">t</p>'];
        yield 'adds noopener to new-tab links' => ['<a href="https://a.test" target="_blank">x</a>', '<a href="https://a.test" target="_blank" rel="noopener noreferrer">x</a>'];
        yield 'keeps unicode' => ['<p>é ü — ok</p>', '<p>é ü — ok</p>'];
    }

    #[DataProvider('cases')]
    public function testSanitizes(string $input, string $expected): void
    {
        self::assertSame($expected, (new HtmlSanitizer())->sanitize($input));
    }
}
