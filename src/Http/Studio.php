<?php

declare(strict_types=1);

namespace PageCarton\Http;

use PageCarton\AI\AIAuditLogger;
use PageCarton\AI\AIClientFactory;
use PageCarton\Application\AIEditService;
use PageCarton\Application\ProposalService;
use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\Http\Controller\AIController;
use PageCarton\Http\Controller\AssetController;
use PageCarton\Http\Controller\CatalogController;
use PageCarton\Http\Controller\ExportController;
use PageCarton\Http\Controller\ProposalController;
use PageCarton\Http\Controller\SessionController;
use PageCarton\Http\Controller\ThemeController;
use PageCarton\Http\Security\Auth;
use PageCarton\Http\Security\LoginThrottle;
use PageCarton\Http\Security\NativeSession;
use PageCarton\Http\Security\SessionInterface;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\JsonThemeStore;
use PageCarton\Persistence\SqliteThemeStore;
use PageCarton\Persistence\StoreMigrator;
use PageCarton\Persistence\ThemeStore;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Templates\ReadyMadeTemplateCatalog;

/**
 * Composition root for the studio web app.
 *
 * Settings come from the environment: STUDIO_STORAGE (sqlite, the default, or json),
 * STUDIO_PASSWORD / STUDIO_PASSWORD_HASH, and the AI provider keys read by AIClientFactory.
 */
final class Studio
{
    /**
     * @param array<string,string>|null $env defaults to the process environment
     * @param null|callable(\Throwable):void $reportError
     */
    public static function kernel(string $storage, ?array $env = null, ?SessionInterface $session = null, ?AIClientFactory $ai = null, mixed $reportError = null, ?string $editorDocument = null): Kernel
    {
        $env ??= array_filter(getenv(), 'is_string');
        $assets = new AssetManager($storage . '/assets');
        $logs = new AIAuditLogger($storage . '/ai-logs');
        $store = self::store($storage, $env);
        $themes = new ThemeService(
            $store,
            compiler: new PageCartonCompiler(assets: $assets),
            htmlCompiler: new Html5Compiler(assets: $assets),
            assets: $assets,
        );
        $templates = new ReadyMadeTemplateCatalog();
        $aiService = new AIEditService($ai ?? new AIClientFactory($env, $logs));
        $proposals = new ProposalService($themes, $aiService, $storage . '/proposals');
        $auth = Auth::fromEnvironment($session ?? new NativeSession(), new LoginThrottle($storage . '/auth'), $env);

        $sessionController = new SessionController($auth, $aiService);
        $catalog = new CatalogController($templates, $logs);
        $themeController = new ThemeController($themes, $templates);
        $assetController = new AssetController($themes, $assets);
        $export = new ExportController($themes);
        $aiController = new AIController($themes, $aiService);
        $proposalController = new ProposalController($proposals);

        $router = new Router();
        $editor = $editorDocument ?? self::editorDocument();
        $page = fn() => is_file($editor)
            ? Response::html((string) file_get_contents($editor))
            : Response::html('<!doctype html><meta charset="utf-8"><title>Theme Studio</title><p>The editor has not been built. Run <code>npm install && npm run build</code>.</p>', 503);
        $router->add('GET', '/', $page);
        $router->add('GET', '/editor', $page);

        $router->add('GET', '/api/session', $sessionController->show(...));
        $router->add('POST', '/api/login', $sessionController->login(...));
        $router->add('POST', '/api/logout', $sessionController->logout(...));

        $router->add('GET', '/api/templates', $catalog->templates(...));
        $router->add('GET', '/api/collection-styles', $catalog->collectionStyles(...));
        $router->add('GET', '/api/components', $catalog->components(...));
        $router->add('GET', '/api/demo-images', $catalog->demoImages(...));
        $router->add('GET', '/api/navigation-styles', $catalog->navigation(...));
        $router->add('GET', '/api/ai-logs', $catalog->logs(...));
        $router->add('GET', '/api/ai-logs/{id}', $catalog->log(...));

        $router->add('GET', '/api/themes', $themeController->index(...));
        $router->add('GET', '/api/themes/{id}', $themeController->show(...));
        $router->add('POST', '/api/themes/{id}', $themeController->create(...));
        $router->add('DELETE', '/api/themes/{id}', $themeController->delete(...));
        $router->add('POST', '/api/themes/{id}/from-template', $themeController->fromTemplate(...));
        $router->add('GET', '/api/themes/{id}/history', $themeController->history(...));
        $router->add('GET', '/api/themes/{id}/versions/{version}', $themeController->version(...));
        $router->add('POST', '/api/themes/{id}/versions/{version}/restore', $themeController->restore(...));
        $router->add('GET', '/api/themes/{id}/versions/{version}/preview/{page}', $themeController->versionPreview(...));
        $router->add('POST', '/api/themes/{id}/operations', $themeController->operations(...));
        $router->add('POST', '/api/themes/{id}/undo', $themeController->undo(...));
        $router->add('POST', '/api/themes/{id}/redo', $themeController->redo(...));
        $router->add('GET', '/api/themes/{id}/preview', $themeController->preview(...));
        $router->add('GET', '/api/themes/{id}/preview/{page}', $themeController->preview(...));
        $router->add('GET', '/api/themes/{id}/html-preview', $themeController->htmlPreview(...));
        $router->add('GET', '/api/themes/{id}/html-preview/{page}', $themeController->htmlPreview(...));
        $router->add('POST', '/api/themes/{id}/design-preview', $themeController->designPreview(...));
        $router->add('POST', '/api/themes/{id}/assets', $assetController->upload(...));
        $router->add('GET', '/media/{file}', $assetController->show(...));
        $router->add('GET', '/api/themes/{id}/export', $export->pagecarton(...));
        $router->add('GET', '/api/themes/{id}/html-export', $export->html5(...));

        $router->add('POST', '/api/themes/{id}/ai-create', $aiController->create(...));
        $router->add('POST', '/api/themes/{id}/ai-edit', $aiController->edit(...));
        $router->add('POST', '/api/themes/{id}/ai-suggest', $aiController->suggestStyle(...));
        $router->add('POST', '/api/themes/{id}/ai-component-design', $aiController->componentDesign(...));

        $router->add('POST', '/api/themes/{id}/proposals', $proposalController->create(...));
        $router->add('GET', '/api/themes/{id}/proposals/{proposal}', $proposalController->show(...));
        $router->add('POST', '/api/themes/{id}/proposals/{proposal}/accept', $proposalController->accept(...));
        $router->add('POST', '/api/themes/{id}/proposals/{proposal}/refine', $proposalController->refine(...));
        $router->add('POST', '/api/themes/{id}/proposals/{proposal}/discard', $proposalController->discard(...));
        $router->add('GET', '/api/themes/{id}/proposals/{proposal}/preview/{page}', $proposalController->preview(...));

        return new Kernel($router, $auth, $reportError);
    }

    /**
     * SQLite by default; on first start, existing JSON themes are copied in (the JSON files stay as a backup).
     *
     * @param array<string,string> $env
     */
    public static function store(string $storage, array $env): ThemeStore
    {
        if (strtolower($env['STUDIO_STORAGE'] ?? 'sqlite') === 'json' || !extension_loaded('pdo_sqlite')) {
            return new JsonThemeStore($storage);
        }
        $database = $storage . '/studio.sqlite';
        $isNew = !is_file($database);
        $store = SqliteThemeStore::open($database);
        if ($isNew && glob($storage . '/themes/*.json')) {
            (new StoreMigrator())->migrate(new JsonThemeStore($storage), $store);
        }

        return $store;
    }

    /** The editor app built by Vite into public/app. */
    private static function editorDocument(): string
    {
        return dirname(__DIR__, 2) . '/public/app/index.html';
    }
}
