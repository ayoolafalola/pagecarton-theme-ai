<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\ThemeService;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\Operations\OperationApplier;
use PageCarton\Renderer\EditorRenderer;
use PageCarton\Templates\ReadyMadeTemplateCatalog;
use PageCarton\Theme\ThemeState;

/** Theme CRUD, operations, history and previews. Route params: id, page, version. */
final class ThemeController
{
    public function __construct(
        private readonly ThemeService $themes,
        private readonly ReadyMadeTemplateCatalog $templates,
        private readonly EditorRenderer $renderer = new EditorRenderer(),
    ) {}

    public function index(Request $request): Response
    {
        return Response::json(['themes' => $this->themes->list()]);
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params): Response
    {
        return Response::json($this->themes->load($params['id'])->toArray());
    }

    /** @param array<string,string> $params */
    public function create(Request $request, array $params): Response
    {
        return Response::json($this->themes->create($params['id'], ThemeState::fromArray($request->json()))->toArray(), 201);
    }

    /** @param array<string,string> $params */
    public function fromTemplate(Request $request, array $params): Response
    {
        $templateId = trim((string) $request->input('template_id', ''));
        if ($templateId === '') {
            throw new \InvalidArgumentException('Template is required.');
        }
        $theme = $this->templates->create($templateId, $params['id'], trim((string) $request->input('site_name', '')), (string) $request->input('description', ''));

        return Response::json($this->themes->create($params['id'], $theme, ['source' => 'template', 'template_id' => $templateId])->toArray(), 201);
    }

    /** @param array<string,string> $params */
    public function delete(Request $request, array $params): Response
    {
        $this->themes->delete($params['id']);

        return Response::json(['deleted' => true, 'id' => $params['id']]);
    }

    /** @param array<string,string> $params */
    public function history(Request $request, array $params): Response
    {
        return Response::json(['history' => $this->themes->history($params['id'])]);
    }

    /** @param array<string,string> $params */
    public function operations(Request $request, array $params): Response
    {
        $operations = $request->input('operations', []);
        if (!is_array($operations)) {
            throw new \InvalidArgumentException('operations must be a list.');
        }
        $meta = ['source' => 'user'];
        $summary = trim((string) $request->input('summary', ''));
        if ($summary !== '') {
            $meta['summary'] = mb_substr($summary, 0, 200);
        }

        return Response::json($this->themes->apply($params['id'], array_values($operations), $request->expectedVersion(), $meta)->toArray());
    }

    /** @param array<string,string> $params */
    public function undo(Request $request, array $params): Response
    {
        return Response::json($this->themes->undo($params['id'], $request->expectedVersion())->toArray());
    }

    /** @param array<string,string> $params */
    public function redo(Request $request, array $params): Response
    {
        return Response::json($this->themes->redo($params['id'], $request->expectedVersion())->toArray());
    }

    /** @param array<string,string> $params */
    public function restore(Request $request, array $params): Response
    {
        return Response::json($this->themes->restore($params['id'], (int) $params['version'], $request->expectedVersion())->toArray());
    }

    /** @param array<string,string> $params */
    public function version(Request $request, array $params): Response
    {
        return Response::json($this->themes->version($params['id'], (int) $params['version'])->toArray());
    }

    /** @param array<string,string> $params */
    public function versionPreview(Request $request, array $params): Response
    {
        return Response::html($this->renderer->renderPage($this->themes->version($params['id'], (int) $params['version']), $params['page']));
    }

    /** @param array<string,string> $params */
    public function preview(Request $request, array $params): Response
    {
        return Response::html($this->renderer->renderPage($this->themes->load($params['id']), $params['page'] ?? 'home'));
    }

    /** @param array<string,string> $params */
    public function htmlPreview(Request $request, array $params): Response
    {
        return Response::html($this->themes->htmlPreview($params['id'], $params['page'] ?? 'home'));
    }

    /** Renders unsaved operations on a copy of the theme, for live design previews. @param array<string,string> $params */
    public function designPreview(Request $request, array $params): Response
    {
        $theme = $this->themes->load($params['id'])->copy();
        $operations = $request->input('operations', []);
        (new OperationApplier())->applyMany($theme, is_array($operations) ? array_values($operations) : []);

        return Response::html($this->renderer->renderPage($theme, (string) $request->input('page', 'home')));
    }
}
