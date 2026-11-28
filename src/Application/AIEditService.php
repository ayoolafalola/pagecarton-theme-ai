<?php

declare(strict_types=1);

namespace PageCarton\Application;

use PageCarton\AI\AIClientFactory;
use PageCarton\AI\ThemeEditor;
use PageCarton\AI\ThemeGenerator;
use PageCarton\Application\Policy\OperationPolicy;
use PageCarton\Context\ContextManager;
use PageCarton\Theme\ThemeState;

/** Turns natural-language requests into operations, limited by an OperationPolicy. */
final class AIEditService
{
    public function __construct(
        private readonly AIClientFactory $clients,
        private readonly ContextManager $context = new ContextManager(),
    ) {}

    public function isConfigured(): bool
    {
        return $this->clients->isConfigured();
    }

    /** @return array{provider:?string,model:?string} */
    public function describe(): array
    {
        return ['provider' => $this->clients->provider(), 'model' => $this->clients->model()];
    }

    /**
     * Asks the model for operations and splits them into those the policy allows and those it rejects.
     *
     * @return array{operations:list<array<string,mixed>>,rejected:list<array<string,mixed>>}
     */
    public function propose(ThemeState $theme, string $instruction, OperationPolicy $policy, ?string $page = null, ?string $component = null): array
    {
        $instruction = trim($instruction);
        if ($instruction === '') {
            throw new \InvalidArgumentException('AI instruction cannot be empty.');
        }
        $guidance = $policy->guidance();
        $prompt = $guidance === '' ? $instruction : $guidance . ' User request: ' . $instruction;
        $operations = (new ThemeEditor($this->clients->create(), $this->context))->operations($theme, $prompt, $page, $component);
        $allowed = [];
        $rejected = [];
        foreach ($operations as $operation) {
            if ($policy->allows($operation)) {
                $allowed[] = $operation;
            } else {
                $rejected[] = $operation + ['reason' => 'Outside what this request may change.'];
            }
        }

        return ['operations' => $allowed, 'rejected' => $rejected];
    }

    public function generate(string $instruction): ThemeState
    {
        $instruction = trim($instruction);
        if ($instruction === '') {
            throw new \InvalidArgumentException('AI instruction cannot be empty.');
        }

        return (new ThemeGenerator($this->clients->create()))->generate($instruction, $this->context->forCreate());
    }
}
