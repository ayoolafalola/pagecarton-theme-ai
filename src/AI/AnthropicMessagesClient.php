<?php

declare(strict_types=1);

namespace PageCarton\AI;

use PageCarton\Application\Exception\ConfigurationException;

/**
 * Claude client using the official Anthropic PHP SDK (anthropic-ai/sdk, plus any PSR-18 HTTP client
 * such as guzzlehttp/guzzle). The SDK is optional: the engine runs without it, and this client
 * explains what to install when it is missing.
 *
 * Requests use structured outputs (output_config.format) with the same schemas as the OpenAI
 * client, and opt into server-side refusal fallbacks so a policy decline is retried on the
 * model's default fallback instead of failing the edit.
 */
final class AnthropicMessagesClient implements AIClientInterface
{
    public const DEFAULT_MODEL = 'claude-opus-5-5';

    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * @param null|callable(array<string,mixed>):array<string,mixed> $transport receives the SDK's named
     *        arguments and returns the API response as an array; defaults to the SDK itself
     * @param string $effort output_config.effort: low, medium, high, xhigh or max
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = self::DEFAULT_MODEL,
        private readonly mixed $transport = null,
        private readonly ?AIAuditLogger $logger = null,
        private readonly string $effort = 'medium',
        private readonly int $maxTokens = 16000,
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('Anthropic API key cannot be empty.');
        }
    }

    public function complete(AIRequest $request): AIResponse
    {
        $schema = $request->schema !== [] ? $request->schema : ($request->action === 'edit_theme' ? SchemaFactory::operations() : SchemaFactory::themeState());
        $params = [
            'model' => $this->model,
            'maxTokens' => $this->maxTokens,
            'system' => StructuredOutputDecoder::INSTRUCTIONS,
            'messages' => [[
                'role' => 'user',
                'content' => json_encode(['action' => $request->action, 'instruction' => $request->instruction, 'context' => $request->context], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]],
            'outputConfig' => [
                'effort' => $this->effort,
                'format' => ['type' => 'json_schema', 'schema' => $schema],
            ],
            'betas' => [self::FALLBACK_BETA],
            'fallbacks' => 'default',
        ];
        $started = microtime(true);
        $response = null;
        $data = null;
        try {
            $response = $this->transport !== null ? ($this->transport)($params) : $this->send($params);
            $data = (new StructuredOutputDecoder())->decode($request->action, $this->extract($response));
            $this->log($request, $params, $response, $data, null, $started);

            return new AIResponse($data);
        } catch (\Throwable $error) {
            $this->log($request, $params, $response, $data, $error, $started);
            throw $error;
        }
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    private function send(array $params): array
    {
        if (!class_exists(\Anthropic\Client::class)) {
            throw new ConfigurationException('The Anthropic provider needs the official SDK: run composer require anthropic-ai/sdk guzzlehttp/guzzle');
        }
        $client = new \Anthropic\Client(apiKey: $this->apiKey);
        $message = $client->beta->messages->create(...$params);
        $decoded = json_decode((string) json_encode($message, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string,mixed> $response
     * @return array<string,mixed>
     */
    private function extract(array $response): array
    {
        $stopReason = (string) ($response['stop_reason'] ?? '');
        if ($stopReason === 'refusal') {
            $category = (string) ($response['stop_details']['category'] ?? '');
            throw new \RuntimeException('Claude declined this request' . ($category !== '' ? " ({$category})" : '') . '. Try rephrasing it.');
        }
        if ($stopReason === 'max_tokens') {
            throw new \RuntimeException('Claude ran out of output space before finishing. Try a smaller request.');
        }
        foreach ($response['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $data = json_decode((string) ($block['text'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($data)) {
                    break;
                }

                return $data;
            }
        }
        throw new \RuntimeException('Claude response contained no structured output.');
    }

    /**
     * @param array<string,mixed> $params
     * @param array<string,mixed>|null $response
     * @param array<string,mixed>|null $result
     */
    private function log(AIRequest $request, array $params, ?array $response, ?array $result, ?\Throwable $error, float $started): void
    {
        if ($this->logger === null) {
            return;
        }
        try {
            $this->logger->record($request, $params, $response, $result, $error, $started);
        } catch (\Throwable) {
        }
    }
}
