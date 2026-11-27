<?php

declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use PageCarton\AI\AIAuditLogger;
use PageCarton\AI\OpenAIResponsesClient;
use PageCarton\AI\ThemeEditor;
use PageCarton\AI\ThemeGenerator;
use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\Context\ContextManager;
use PageCarton\Operations\OperationApplier;
use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\PageCarton\PageCartonCompiler;
use PageCarton\Persistence\JsonThemeRepository;
use PageCarton\Persistence\VersionStore;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Renderer\Html5Compiler;
use PageCarton\Templates\ReadyMadeTemplateCatalog;
use PageCarton\Theme\ThemeState;

$storage = dirname(__DIR__) . '/var';
$assetManager = new AssetManager($storage . '/assets');
$service = new ThemeService(new JsonThemeRepository($storage . '/themes'), new VersionStore($storage . '/versions'), compiler: new PageCartonCompiler(assets: $assetManager), htmlCompiler: new Html5Compiler(assets: $assetManager), assets: $assetManager);
$previewRenderer = new EditorRenderer(assets: $assetManager);
$aiLogs = new AIAuditLogger($storage . '/ai-logs');
$templates = new ReadyMadeTemplateCatalog();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$parts = array_values(array_filter(explode('/', trim((string) $path, '/'))));
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
try {
    if ($path === '/' || $path === '/editor') {
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/editor.html');
        exit;
    }
    if ($method === 'GET' && $path === '/api/themes') {
        json(['themes' => $service->list()]);
    }
    if ($method === 'GET' && $path === '/api/templates') {
        json(['categories' => [['id' => 'ecommerce','name' => 'Ecommerce (Online Shop)','available' => true],['id' => 'blog','name' => 'Blog','available' => false],['id' => 'corporate','name' => 'Corporate','available' => false],['id' => 'personal','name' => 'Personal','available' => false],['id' => 'landing','name' => 'Sales / Landing Page','available' => false]],'templates' => $templates->list()]);
    }
    if ($method === 'GET' && $path === '/api/collection-styles') {
        json((new CollectionStyleRegistry())->catalog());
    }
    if ($method === 'GET' && $path === '/api/ai-logs') {
        json(['logs' => $aiLogs->list()]);
    }
    if ($method === 'GET' && count($parts) === 3 && $parts[0] === 'api' && $parts[1] === 'ai-logs') {
        json($aiLogs->get($parts[2]));
    }
    if (count($parts) >= 3 && $parts[0] === 'api' && $parts[1] === 'themes') {
        $id = $parts[2];
        if ($method === 'POST' && count($parts) === 3) {
            $theme = $service->create($id, ThemeState::fromArray(body()));
            json($theme->toArray(), 201);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'from-template') {
            $input = body();
            $templateId = trim((string) ($input['template_id'] ?? ''));
            $siteName = trim((string) ($input['site_name'] ?? ''));
            if ($templateId === '') {
                throw new InvalidArgumentException('Template is required.');
            }
            $theme = $templates->create($templateId, $id, $siteName, (string) ($input['description'] ?? ''));
            json($service->create($id, $theme)->toArray(), 201);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'ai-create') {
            $input = body();
            $key = (string) getenv('OPENAI_API_KEY');
            if ($key === '') {
                throw new RuntimeException('OPENAI_API_KEY is not configured on the server.');
            }
            $instruction = trim((string) ($input['instruction'] ?? ''));
            if ($instruction === '') {
                throw new InvalidArgumentException('AI instruction cannot be empty.');
            }
            $model = (string) (getenv('OPENAI_MODEL') ?: 'gpt-4o-mini');
            $theme = (new ThemeGenerator(new OpenAIResponsesClient($key, $model, logger: $aiLogs)))->generate($instruction, (new ContextManager())->forCreate());
            json($service->create($id, $theme)->toArray(), 201);
        }
        if ($method === 'GET' && count($parts) === 3) {
            json($service->load($id)->toArray());
        }
        if ($method === 'DELETE' && count($parts) === 3) {
            $service->delete($id);
            json(['deleted' => true,'id' => $id]);
        }
        if ($method === 'GET' && ($parts[3] ?? '') === 'history') {
            json(['history' => $service->history($id)]);
        }
        if ($method === 'GET' && ($parts[3] ?? '') === 'preview') {
            $theme = $service->load($id);
            $page = $parts[4] ?? 'home';
            header('Content-Type: text/html; charset=utf-8');
            echo $previewRenderer->renderPage($theme, $page);
            exit;
        }
        if ($method === 'GET' && ($parts[3] ?? '') === 'html-preview') {
            $page = $parts[4] ?? 'home';
            header('Content-Type: text/html; charset=utf-8');
            echo $service->htmlPreview($id, $page);
            exit;
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'operations') {
            json($service->apply($id, body()['operations'] ?? [])->toArray());
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'assets') {
            $input = body();
            $assetId = (string) ($input['id'] ?? '');
            $data = (string) ($input['data_url'] ?? '');
            if (!preg_match('#^data:([a-z0-9.+-]+/[a-z0-9.+-]+);base64,(.+)$#is', $data, $match)) {
                throw new InvalidArgumentException('Asset must be a base64 data URL.');
            }
            $binary = base64_decode($match[2], true);
            if ($binary === false || strlen($binary) > 10 * 1024 * 1024) {
                throw new InvalidArgumentException('Asset is invalid or larger than 10 MB.');
            }
            $temporary = tempnam(sys_get_temp_dir(), 'pc-upload-');
            if ($temporary === false) {
                throw new RuntimeException('Unable to create upload file.');
            }
            try {
                file_put_contents($temporary, $binary);
                $asset = $assetManager->import($assetId, $temporary, (string) ($input['alt'] ?? ''));
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
            $theme = $service->apply($id, [['op' => 'update','target' => 'assets.' . $assetId,'value' => $asset]]);
            json(['asset' => $theme->assets[$assetId],'theme' => $theme->toArray()], 201);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'design-preview') {
            $input = body();
            $theme = $service->load($id)->copy();
            (new OperationApplier())->applyMany($theme, $input['operations'] ?? []);
            $page = (string) ($input['page'] ?? 'home');
            header('Content-Type: text/html; charset=utf-8');
            echo $previewRenderer->renderPage($theme, $page);
            exit;
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'ai-suggest') {
            $input = body();
            $key = (string) getenv('OPENAI_API_KEY');
            if ($key === '') {
                throw new RuntimeException('OPENAI_API_KEY is not configured on the server.');
            }
            $instruction = trim((string) ($input['instruction'] ?? ''));
            if ($instruction === '') {
                throw new InvalidArgumentException('AI instruction cannot be empty.');
            }
            $model = (string) (getenv('OPENAI_MODEL') ?: 'gpt-4o-mini');
            $theme = $service->load($id);
            $editor = new ThemeEditor(new OpenAIResponsesClient($key, $model, logger: $aiLogs));
            $prompt = 'Suggest a cohesive visual style as operations only. Limit operations to design.* and, when a component is selected, its variant or props._style fields. Do not alter copy, pages, navigation, or content. User request: ' . $instruction;
            $operations = $editor->operations($theme, $prompt, isset($input['page']) ? (string) $input['page'] : null, isset($input['component']) && (string) $input['component'] !== '' ? (string) $input['component'] : null);
            $allowed = array_values(array_filter($operations, fn($op) => str_starts_with((string) ($op['target'] ?? ''), 'design.') || preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.(variant|props\._style(?:\.|$))/', (string) ($op['target'] ?? ''))));
            if ($allowed === []) {
                throw new RuntimeException('AI did not return usable style suggestions.');
            }
            json(['operations' => $allowed]);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'ai-component-design') {
            $input = body();
            $key = (string) getenv('OPENAI_API_KEY');
            if ($key === '') {
                throw new RuntimeException('OPENAI_API_KEY is not configured on the server.');
            }
            $page = (string) ($input['page'] ?? '');
            $component = (string) ($input['component'] ?? '');
            $instruction = trim((string) ($input['instruction'] ?? ''));
            if ($page === '' || $component === '' || $instruction === '') {
                throw new InvalidArgumentException('Page, component and design request are required.');
            }
            $model = (string) (getenv('OPENAI_MODEL') ?: 'gpt-4o-mini');
            $theme = $service->load($id);
            $editor = new ThemeEditor(new OpenAIResponsesClient($key, $model, logger: $aiLogs));
            $styleIds = implode(', ', array_column((new CollectionStyleRegistry())->catalog()['styles'], 'id'));
            $prompt = 'Design only the selected component. Use variant and props._style. For collections, choose props.style from: ' . $styleIds . '. You may also set props.show_image boolean and props.columns from 1 to 4. Content type and presentation style are independent. Do not edit textual content or content type. Request: ' . $instruction;
            $operations = $editor->operations($theme, $prompt, $page, $component);
            $prefix = $page . '.' . $component . '.';
            $allowed = array_values(array_filter($operations, fn($op) => str_starts_with((string) ($op['target'] ?? ''), $prefix . 'variant') || str_starts_with((string) ($op['target'] ?? ''), $prefix . 'props._style') || in_array((string) ($op['target'] ?? ''), [$prefix . 'props.style',$prefix . 'props.show_image',$prefix . 'props.columns'], true)));
            if ($allowed === []) {
                throw new RuntimeException('AI did not return a usable component design.');
            }
            json(['operations' => $allowed]);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'ai-edit') {
            $input = body();
            $key = (string) getenv('OPENAI_API_KEY');
            if ($key === '') {
                throw new RuntimeException('OPENAI_API_KEY is not configured on the server.');
            }
            $model = (string) (getenv('OPENAI_MODEL') ?: 'gpt-4o-mini');
            $result = $service->applyAI($id, new ThemeEditor(new OpenAIResponsesClient($key, $model, logger: $aiLogs)), (string) ($input['instruction'] ?? ''), isset($input['page']) ? (string) $input['page'] : null, isset($input['component']) && (string) $input['component'] !== '' ? (string) $input['component'] : null);
            json(['theme' => $result['theme']->toArray(),'operations' => $result['operations']]);
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'undo') {
            json($service->undo($id)->toArray());
        }
        if ($method === 'POST' && ($parts[3] ?? '') === 'redo') {
            json($service->redo($id)->toArray());
        }
        if ($method === 'GET' && ($parts[3] ?? '') === 'export') {
            $file = tempnam(sys_get_temp_dir(), 'pc-theme-');
            if ($file === false) {
                throw new RuntimeException('Unable to create export file.');
            }
            $service->exportZip($id, $file);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $id . '.zip"');
            header('Content-Length: ' . filesize($file));
            readfile($file);
            unlink($file);
            exit;
        }
        if ($method === 'GET' && ($parts[3] ?? '') === 'html-export') {
            $file = tempnam(sys_get_temp_dir(), 'html5-theme-');
            if ($file === false) {
                throw new RuntimeException('Unable to create HTML export file.');
            }
            $service->exportHtmlZip($id, $file);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $id . '-html5.zip"');
            header('Content-Length: ' . filesize($file));
            readfile($file);
            unlink($file);
            exit;
        }
    }
    json(['error' => ['code' => 'NOT_FOUND','message' => 'Route not found.']], 404);
} catch (Throwable $error) {
    json(['error' => ['code' => 'REQUEST_FAILED','message' => $error->getMessage()]], 400);
}
function body(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new InvalidArgumentException('JSON request body must be an object.');
    }
    return $decoded;
}
function json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}
