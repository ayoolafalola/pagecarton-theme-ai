<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\AI\AIClientFactory;
use PageCarton\AI\AIRequest;
use PageCarton\AI\AnthropicMessagesClient;
use PageCarton\AI\OpenAIResponsesClient;
use PageCarton\AI\SchemaFactory;
use PageCarton\AI\ThemeEditor;
use PageCarton\Application\Exception\ConfigurationException;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class AIProvidersTest extends TestCase
{
    public function testFactoryPicksTheProviderWithAKey(): void
    {
        self::assertNull((new AIClientFactory([]))->provider());
        self::assertFalse((new AIClientFactory([]))->isConfigured());

        $anthropic = new AIClientFactory(['ANTHROPIC_API_KEY' => 'k']);
        self::assertSame('anthropic', $anthropic->provider());
        self::assertSame('claude-opus-5-5', $anthropic->model());
        self::assertInstanceOf(AnthropicMessagesClient::class, $anthropic->create());

        $openai = new AIClientFactory(['OPENAI_API_KEY' => 'k', 'OPENAI_MODEL' => 'gpt-test']);
        self::assertSame('gpt-test', $openai->model());
        self::assertInstanceOf(OpenAIResponsesClient::class, $openai->create());
    }

    public function testExplicitProviderWinsAndNeedsItsKey(): void
    {
        $both = ['OPENAI_API_KEY' => 'a', 'ANTHROPIC_API_KEY' => 'b'];

        self::assertSame('anthropic', (new AIClientFactory($both + ['AI_PROVIDER' => 'anthropic']))->provider());
        self::assertSame('openai', (new AIClientFactory($both + ['AI_PROVIDER' => 'openai']))->provider());
        self::assertNull((new AIClientFactory(['AI_PROVIDER' => 'anthropic', 'OPENAI_API_KEY' => 'a']))->provider());
    }

    public function testFactoryExplainsMissingConfiguration(): void
    {
        $this->expectException(ConfigurationException::class);
        (new AIClientFactory([]))->create();
    }

    /** @return array{0:AnthropicMessagesClient,1:\ArrayObject<string,mixed>} */
    private function claude(array $response): array
    {
        $captured = new \ArrayObject();
        $client = new AnthropicMessagesClient('key', transport: function (array $params) use ($captured, $response): array {
            $captured->exchangeArray($params);

            return $response;
        });

        return [$client, $captured];
    }

    public function testClaudeRequestsStructuredOutputWithFallbacks(): void
    {
        [$client, $captured] = $this->claude(['stop_reason' => 'end_turn', 'content' => [
            ['type' => 'thinking', 'thinking' => ''],
            ['type' => 'text', 'text' => Fixtures::operationsJson([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value_json' => '"Claude"', 'after' => null]])],
        ]]);
        $theme = Fixtures::theme();
        (new ThemeEditor($client))->edit($theme, 'Rename', 'home', 'hero_01');

        self::assertSame('Claude', $theme->findComponent('home', 'hero_01')->props['heading']);
        self::assertSame('claude-opus-5-5', $captured['model']);
        self::assertSame('json_schema', $captured['outputConfig']['format']['type']);
        self::assertSame(SchemaFactory::operations(), $captured['outputConfig']['format']['schema']);
        self::assertSame('medium', $captured['outputConfig']['effort']);
        self::assertSame('default', $captured['fallbacks']);
        self::assertSame(['server-side-fallback-2026-07-01'], $captured['betas']);
        self::assertArrayNotHasKey('thinking', $captured->getArrayCopy(), 'Opus 5.5 rejects thinking settings other than adaptive');
    }

    public function testClaudeRefusalsBecomeClearErrors(): void
    {
        [$client] = $this->claude(['stop_reason' => 'refusal', 'stop_details' => ['category' => 'cyber'], 'content' => []]);

        $this->expectExceptionMessage('Claude declined this request (cyber)');
        $client->complete(new AIRequest('edit_theme', 'x'));
    }

    public function testClaudeTruncationBecomesAClearError(): void
    {
        [$client] = $this->claude(['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"operations":[']]]);

        $this->expectExceptionMessage('ran out of output space');
        $client->complete(new AIRequest('edit_theme', 'x'));
    }
}
