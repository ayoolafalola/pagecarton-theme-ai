<?php

declare(strict_types=1);

namespace PageCarton\Application;

use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Application\Policy\ComponentDesignPolicy;
use PageCarton\Application\Policy\FullEditPolicy;
use PageCarton\Application\Policy\OperationPolicy;
use PageCarton\Application\Policy\StyleOnlyPolicy;
use PageCarton\Operations\OperationApplier;
use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;

/**
 * AI changes as reviewable proposals.
 *
 * A proposal records the theme version it was made against and each suggested change with a
 * plain-language summary and whether it can be applied. Nothing is saved to the theme until the
 * proposal is accepted, and accepting fails with a version conflict if the theme changed since.
 */
final class ProposalService
{
    public const MODES = ['edit', 'style', 'component'];

    private readonly string $directory;

    public function __construct(
        private readonly ThemeService $themes,
        private readonly AIEditService $ai,
        string $directory = '',
        private readonly OperationApplier $applier = new OperationApplier(),
        private readonly ThemeValidator $validator = new ThemeValidator(),
        private readonly OperationSummarizer $summarizer = new OperationSummarizer(),
    ) {
        $this->directory = $directory !== '' ? $directory : sys_get_temp_dir() . '/pagecarton-proposals';
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Unable to create the proposal directory.');
        }
    }

    /** @return array<string,mixed> */
    public function create(string $themeId, string $instruction, string $mode = 'edit', ?string $page = null, ?string $component = null, ?string $parentId = null): array
    {
        if (!in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException('Unknown proposal mode: ' . $mode);
        }
        $theme = $this->themes->load($themeId);
        $result = $this->ai->propose($theme, $instruction, $this->policy($mode, $page, $component), $page, $component);

        return $this->build($themeId, $theme, $instruction, $mode, $page, $component, $result['operations'], $result['rejected'], $parentId);
    }

    /**
     * Builds and stores a proposal from operations already in hand (used by create and by tests).
     *
     * @param list<array<string,mixed>> $operations
     * @param list<array<string,mixed>> $rejected operations the policy refused
     * @return array<string,mixed>
     */
    public function build(string $themeId, ThemeState $theme, string $instruction, string $mode, ?string $page, ?string $component, array $operations, array $rejected = [], ?string $parentId = null): array
    {
        $working = $theme->copy();
        $changes = [];
        foreach ($operations as $index => $operation) {
            $change = ['index' => $index, 'operation' => $operation, 'summary' => $this->summarizer->summarize($working, $operation), 'valid' => true, 'error' => null];
            try {
                $candidate = $working->copy();
                $this->applier->applyMany($candidate, [$operation]);
                $this->validator->validate($candidate)->throwIfInvalid();
                $working = $candidate;
            } catch (\Throwable $error) {
                $change['valid'] = false;
                $change['error'] = $error->getMessage();
            }
            $changes[] = $change;
        }
        foreach ($rejected as $operation) {
            $changes[] = [
                'index' => count($changes),
                'operation' => $operation,
                'summary' => $this->summarizer->summarize($theme, $operation),
                'valid' => false,
                'error' => (string) ($operation['reason'] ?? 'Outside what this request may change.'),
            ];
        }
        $proposal = [
            'id' => bin2hex(random_bytes(8)),
            'theme_id' => $themeId,
            'base_version' => (int) ($theme->theme['version'] ?? 0),
            'instruction' => $instruction,
            'mode' => $mode,
            'page' => $page,
            'component' => $component,
            'parent_id' => $parentId,
            'status' => 'open',
            'changes' => $changes,
            'ai' => $this->ai->describe(),
            'created_at' => gmdate(DATE_ATOM),
        ];
        $this->save($proposal);

        return $proposal;
    }

    /** @return array<string,mixed> */
    public function get(string $themeId, string $id): array
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $id)) {
            throw new NotFoundException('Proposal not found.');
        }
        $path = $this->path($id);
        $proposal = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (!is_array($proposal) || ($proposal['theme_id'] ?? null) !== $themeId) {
            throw new NotFoundException('Proposal not found.');
        }

        return $proposal;
    }

    /** The theme as it would look with the selected changes applied (all valid ones by default). */
    public function previewTheme(string $themeId, string $id, ?array $selected = null): ThemeState
    {
        $proposal = $this->get($themeId, $id);
        $theme = $this->themes->version($themeId, (int) $proposal['base_version']);
        $this->applier->applyMany($theme, $this->selectedOperations($proposal, $selected));

        return $theme;
    }

    /**
     * @param list<int>|null $selected change indexes to apply; null applies every valid change
     * @return array{theme:ThemeState,proposal:array<string,mixed>}
     */
    public function accept(string $themeId, string $id, ?array $selected = null): array
    {
        $proposal = $this->get($themeId, $id);
        if ($proposal['status'] !== 'open') {
            throw new \InvalidArgumentException('This proposal was already ' . $proposal['status'] . '.');
        }
        $operations = $this->selectedOperations($proposal, $selected);
        if ($operations === []) {
            throw new \InvalidArgumentException('Select at least one change to apply.');
        }
        $meta = ['source' => 'ai', 'instruction' => $proposal['instruction'], 'proposal_id' => $id] + array_filter($proposal['ai'] ?? []);
        $theme = $this->themes->apply($themeId, $operations, (int) $proposal['base_version'], $meta);
        $proposal['status'] = 'accepted';
        $proposal['accepted_changes'] = $selected ?? array_column(array_filter($proposal['changes'], fn($c) => $c['valid']), 'index');
        $proposal['accepted_version'] = (int) ($theme->theme['version'] ?? 0);
        $this->save($proposal);

        return ['theme' => $theme, 'proposal' => $proposal];
    }

    /** Asks for a revised proposal, giving the model the previous changes and the follow-up request. @return array<string,mixed> */
    public function refine(string $themeId, string $id, string $message): array
    {
        $previous = $this->get($themeId, $id);
        $message = trim($message);
        if ($message === '') {
            throw new \InvalidArgumentException('Say what to change about the proposal.');
        }
        $summaries = implode('; ', array_map(fn($c) => $c['summary'], array_filter($previous['changes'], fn($c) => $c['valid'])));
        $instruction = $previous['instruction'] . "\n\nYour previous proposal was: " . ($summaries !== '' ? $summaries : 'no usable changes') . ".\nRevise it as follows: " . $message;
        $previous['status'] = 'superseded';
        $this->save($previous);

        return $this->create($themeId, $instruction, (string) $previous['mode'], $previous['page'], $previous['component'], $id);
    }

    /** @return array<string,mixed> */
    public function discard(string $themeId, string $id): array
    {
        $proposal = $this->get($themeId, $id);
        $proposal['status'] = 'discarded';
        $this->save($proposal);

        return $proposal;
    }

    /**
     * @param array<string,mixed> $proposal
     * @param list<int>|null $selected
     * @return list<array<string,mixed>>
     */
    private function selectedOperations(array $proposal, ?array $selected): array
    {
        $operations = [];
        foreach ($proposal['changes'] as $change) {
            if (!$change['valid'] || ($selected !== null && !in_array((int) $change['index'], array_map('intval', $selected), true))) {
                continue;
            }
            $operations[] = $change['operation'];
        }

        return $operations;
    }

    private function policy(string $mode, ?string $page, ?string $component): OperationPolicy
    {
        if ($mode === 'style') {
            return new StyleOnlyPolicy();
        }
        if ($mode === 'component') {
            if ($page === null || $component === null) {
                throw new \InvalidArgumentException('Select a section to redesign.');
            }

            return new ComponentDesignPolicy($page, $component, array_column((new CollectionStyleRegistry())->catalog()['styles'], 'id'));
        }

        return new FullEditPolicy();
    }

    /** @param array<string,mixed> $proposal */
    private function save(array $proposal): void
    {
        $path = $this->path((string) $proposal['id']);
        $temporary = $path . '.tmp';
        file_put_contents($temporary, json_encode($proposal, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
        rename($temporary, $path);
    }

    private function path(string $id): string
    {
        return rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $id . '.json';
    }
}
