<?php

declare(strict_types=1);

namespace PageCarton\Application;

use PageCarton\AI\ThemeEditor;
use PageCarton\Application\Exception\NotFoundException;
use PageCarton\Application\Exception\VersionConflictException;
use PageCarton\Assets\AssetManager;
use PageCarton\Assets\DemoImages;
use PageCarton\Operations\OperationApplier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\ThemeStore;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;

/** Every change to a stored theme goes through here: validated, locked, versioned. */
final class ThemeService
{
    public function __construct(
        private readonly ThemeStore $store,
        private readonly OperationApplier $operations = new OperationApplier(),
        private readonly ThemeValidator $validator = new ThemeValidator(),
        private readonly PageCartonCompiler $compiler = new PageCartonCompiler(),
        private readonly Html5Compiler $htmlCompiler = new Html5Compiler(),
        private readonly ?AssetManager $assets = null,
        private readonly OperationSummarizer $summarizer = new OperationSummarizer(),
    ) {}

    /** @param array<string,mixed> $meta */
    public function create(string $id, ThemeState $theme, array $meta = ['source' => 'create']): ThemeState
    {
        $this->validator->validate($theme)->throwIfInvalid();
        $this->guardAssets($theme);

        return $this->store->locked($id, function () use ($id, $theme, $meta): ThemeState {
            if ($this->store->exists($id)) {
                throw new \InvalidArgumentException("Theme already exists: {$id}");
            }
            $this->store->commit($id, $theme, [], $meta);

            return $theme;
        });
    }

    public function load(string $id): ThemeState
    {
        return $this->store->load($id);
    }

    /** @return list<array<string,mixed>> */
    public function list(): array
    {
        return $this->store->list();
    }

    /** @return list<array<string,mixed>> */
    public function history(string $id): array
    {
        return $this->store->history($id);
    }

    public function version(string $id, int $version): ThemeState
    {
        return $this->store->version($id, $version);
    }

    /**
     * Applies an atomic batch of operations as one new version.
     *
     * @param list<array<string,mixed>> $operations
     * @param int|null $expectedVersion the version the caller last saw; a mismatch throws VersionConflictException
     * @param array<string,mixed> $meta
     */
    public function apply(string $id, array $operations, ?int $expectedVersion = null, array $meta = ['source' => 'user']): ThemeState
    {
        if ($operations === []) {
            throw new \InvalidArgumentException('No operations to apply.');
        }

        return $this->store->locked($id, function () use ($id, $operations, $expectedVersion, $meta): ThemeState {
            $current = $this->store->load($id);
            $this->assertVersion($current, $expectedVersion);
            if (($meta['source'] ?? '') === 'user' && !isset($meta['summary'])) {
                $first = $this->summarizer->summarize($current, $operations[0]);
                $meta['summary'] = count($operations) > 1 ? $first . ' and ' . (count($operations) - 1) . ' more' : $first;
            }
            $updated = $this->operations->applyMany($current, $operations);
            $this->validator->validate($updated)->throwIfInvalid();
            $this->guardAssets($updated);
            $this->store->commit($id, $updated, $operations, $meta);

            return $updated;
        });
    }

    /**
     * Asks the AI for operations and applies them as one version.
     *
     * @return array{theme:ThemeState,operations:list<array<string,mixed>>}
     */
    public function applyAI(string $id, ThemeEditor $editor, string $instruction, ?string $pageId = null, ?string $componentId = null, ?int $expectedVersion = null): array
    {
        if (trim($instruction) === '') {
            throw new \InvalidArgumentException('AI instruction cannot be empty.');
        }
        $operations = $editor->operations($this->store->load($id), $instruction, $pageId, $componentId);
        if ($operations === []) {
            throw new \RuntimeException('AI returned no operations.');
        }
        $updated = $this->apply($id, $operations, $expectedVersion, ['source' => 'ai', 'instruction' => $instruction]);

        return ['theme' => $updated, 'operations' => $operations];
    }

    public function undo(string $id, ?int $expectedVersion = null): ThemeState
    {
        return $this->store->locked($id, function () use ($id, $expectedVersion): ThemeState {
            $this->assertVersion($this->store->load($id), $expectedVersion);

            return $this->store->undo($id);
        });
    }

    public function redo(string $id, ?int $expectedVersion = null): ThemeState
    {
        return $this->store->locked($id, function () use ($id, $expectedVersion): ThemeState {
            $this->assertVersion($this->store->load($id), $expectedVersion);

            return $this->store->redo($id);
        });
    }

    /** Makes an earlier version current again by committing a copy of it as a new version. */
    public function restore(string $id, int $version, ?int $expectedVersion = null): ThemeState
    {
        return $this->store->locked($id, function () use ($id, $version, $expectedVersion): ThemeState {
            $this->assertVersion($this->store->load($id), $expectedVersion);
            $state = $this->store->version($id, $version);
            $this->store->commit($id, $state, [], ['source' => 'restore', 'restored_version' => $version]);

            return $state;
        });
    }

    public function exportZip(string $id, string $filename): void
    {
        $this->compiler->writeZip($this->store->load($id), $filename);
    }

    public function exportHtmlZip(string $id, string $filename): void
    {
        $this->htmlCompiler->writeZip($this->store->load($id), $filename);
    }

    public function htmlPreview(string $id, string $page): string
    {
        return $this->htmlCompiler->preview($this->store->load($id), $page, $id);
    }

    public function delete(string $id): void
    {
        if (!$this->store->exists($id)) {
            throw new NotFoundException("Theme not found: {$id}");
        }
        $this->store->delete($id);
    }

    private function assertVersion(ThemeState $current, ?int $expectedVersion): void
    {
        $currentVersion = (int) ($current->theme['version'] ?? 0);
        if ($expectedVersion !== null && $expectedVersion !== $currentVersion) {
            throw new VersionConflictException($expectedVersion, $currentVersion);
        }
    }

    /** Stored files are server-owned: reject asset records that set a server path or name a file the store does not hold. */
    private function guardAssets(ThemeState $theme): void
    {
        DemoImages::assertValid($theme->assets);
        if ($this->assets !== null) {
            $this->assets->assertValid($theme->assets);

            return;
        }
        foreach ($theme->assets as $id => $asset) {
            if (is_array($asset) && (array_key_exists('storage_path', $asset) || array_key_exists('file', $asset))) {
                throw new \InvalidArgumentException("Asset {$id} references a stored file but no asset store is configured.");
            }
        }
    }
}
