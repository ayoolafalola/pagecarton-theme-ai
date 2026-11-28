<?php

declare(strict_types=1);

namespace PageCarton\AI;

use PageCarton\Application\Exception\ConfigurationException;

/**
 * Builds the configured AI client from environment settings.
 *
 * AI_PROVIDER picks "openai" or "anthropic"; without it, the first provider with an API key wins.
 * Models default per provider and can be overridden with OPENAI_MODEL or ANTHROPIC_MODEL.
 */
final class AIClientFactory
{
    public const DEFAULT_MODELS = ['openai' => 'gpt-4o-mini', 'anthropic' => AnthropicMessagesClient::DEFAULT_MODEL];

    /** @var array<string,string> */
    private readonly array $env;

    private ?AIClientInterface $fixed = null;

    /** @param array<string,string>|null $env defaults to the process environment */
    public function __construct(?array $env = null, private readonly ?AIAuditLogger $logger = null)
    {
        $this->env = $env ?? array_filter(getenv(), 'is_string');
    }

    /** A factory that always returns $client, for tests and custom providers. */
    public static function fixed(AIClientInterface $client, string $provider = 'custom', string $model = 'custom'): self
    {
        $factory = new self(['AI_PROVIDER' => $provider, strtoupper($provider) . '_MODEL' => $model]);
        $factory->fixed = $client;

        return $factory;
    }

    public function isConfigured(): bool
    {
        return $this->provider() !== null;
    }

    public function provider(): ?string
    {
        if ($this->fixed !== null) {
            return strtolower($this->env['AI_PROVIDER']);
        }
        $chosen = strtolower(trim($this->env['AI_PROVIDER'] ?? ''));
        if ($chosen !== '') {
            return array_key_exists($chosen, self::DEFAULT_MODELS) && $this->key($chosen) !== '' ? $chosen : null;
        }
        foreach (array_keys(self::DEFAULT_MODELS) as $provider) {
            if ($this->key($provider) !== '') {
                return $provider;
            }
        }

        return null;
    }

    public function model(): ?string
    {
        $provider = $this->provider();
        if ($provider === null) {
            return null;
        }
        $override = trim($this->env[strtoupper($provider) . '_MODEL'] ?? '');

        return $override !== '' ? $override : (self::DEFAULT_MODELS[$provider] ?? null);
    }

    public function create(): AIClientInterface
    {
        if ($this->fixed !== null) {
            return $this->fixed;
        }
        $provider = $this->provider() ?? throw new ConfigurationException('No AI provider is configured. Set OPENAI_API_KEY or ANTHROPIC_API_KEY on the server.');
        $model = (string) $this->model();

        return match ($provider) {
            'openai' => new OpenAIResponsesClient($this->key('openai'), $model, logger: $this->logger),
            'anthropic' => new AnthropicMessagesClient($this->key('anthropic'), $model, logger: $this->logger),
            default => throw new ConfigurationException("Unknown AI provider: {$provider}"),
        };
    }

    private function key(string $provider): string
    {
        return trim($this->env[strtoupper($provider) . '_API_KEY'] ?? '');
    }
}
