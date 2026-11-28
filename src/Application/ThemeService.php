<?php

declare(strict_types=1);

namespace PageCarton\Application;

use PageCarton\AI\ThemeEditor;
use PageCarton\Assets\AssetManager;
use PageCarton\Operations\OperationApplier;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\ThemeRepositoryInterface;
use PageCarton\Persistence\VersionStore;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;

final class ThemeService
{
    public function __construct(
        private readonly ThemeRepositoryInterface $themes,
        private readonly VersionStore $versions,
        private readonly OperationApplier $operations = new OperationApplier(),
        private readonly ThemeValidator $validator = new ThemeValidator(),
        private readonly PageCartonCompiler $compiler = new PageCartonCompiler(),
        private readonly Html5Compiler $htmlCompiler = new Html5Compiler(),
        private readonly ?AssetManager $assets = null,
    ) {}

    public function create(string $id, ThemeState $theme): ThemeState
    {
        $this->validator->validate($theme)->throwIfInvalid();
        $this->guardAssets($theme);
        if ($this->themes->exists($id)) {
            throw new \RuntimeException("Theme already exists: {$id}");
        }
        $version = $this->versions->commit($id, $theme);
        $theme->theme['version'] = $version;
        $this->themes->save($id, $theme);
        return $theme;
    }

    public function load(string $id): ThemeState
    {
        return $this->themes->load($id);
    }

    public function list(): array
    {
        return $this->themes->list();
    }

    public function history(string $id): array
    {
        return $this->versions->history($id);
    }

    public function apply(string $id, array $operations): ThemeState
    {
        $current = $this->themes->load($id);
        $updated = $this->operations->applyMany($current, $operations);
        $this->validator->validate($updated)->throwIfInvalid();
        $this->guardAssets($updated);
        $version = $this->versions->commit($id, $updated, $operations);
        $updated->theme['version'] = $version;
        $this->themes->save($id, $updated);
        return $updated;
    }

    public function applyAI(
        string $id,
        ThemeEditor $editor,
        string $instruction,
        ?string $pageId = null,
        ?string $componentId = null,
    ): array {
        if (trim($instruction) === '') {
            throw new \InvalidArgumentException('AI instruction cannot be empty.');
        }
        $current = $this->themes->load($id);
        $operations = $editor->operations($current, $instruction, $pageId, $componentId);
        if ($operations === []) {
            throw new \RuntimeException('AI returned no operations.');
        }
        $updated = $this->apply($id, $operations);
        return ['theme' => $updated,'operations' => $operations];
    }

    public function undo(string $id): ThemeState
    {
        $state = $this->versions->undo($id);
        $this->themes->save($id, $state);
        return $state;
    }

    public function redo(string $id): ThemeState
    {
        $state = $this->versions->redo($id);
        $this->themes->save($id, $state);
        return $state;
    }

    public function exportZip(string $id, string $filename): void
    {
        $this->compiler->writeZip($this->themes->load($id), $filename);
    }

    public function exportHtmlZip(string $id, string $filename): void
    {
        $this->htmlCompiler->writeZip($this->themes->load($id), $filename);
    }

    public function htmlPreview(string $id, string $page): string
    {
        return $this->htmlCompiler->preview($this->themes->load($id), $page, $id);
    }

    public function delete(string $id): void
    {
        if (!$this->themes->exists($id)) {
            throw new \RuntimeException("Theme not found: {$id}");
        }
        $this->themes->delete($id);
        $this->versions->delete($id);
    }

    /** Stored files are server-owned: reject asset records that set a server path or name a file the store does not hold. */
    private function guardAssets(ThemeState $theme): void
    {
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
