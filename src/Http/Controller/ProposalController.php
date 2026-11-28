<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\ProposalService;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\Renderer\EditorRenderer;

final class ProposalController
{
    public function __construct(private readonly ProposalService $proposals, private readonly EditorRenderer $renderer = new EditorRenderer()) {}

    /** @param array<string,string> $params */
    public function create(Request $request, array $params): Response
    {
        $proposal = $this->proposals->create(
            $params['id'],
            (string) $request->input('instruction', ''),
            (string) $request->input('mode', 'edit'),
            $this->optional($request, 'page'),
            $this->optional($request, 'component'),
        );

        return Response::json($proposal, 201);
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params): Response
    {
        return Response::json($this->proposals->get($params['id'], $params['proposal']));
    }

    /** @param array<string,string> $params */
    public function accept(Request $request, array $params): Response
    {
        $selected = $request->input('selected');
        $result = $this->proposals->accept($params['id'], $params['proposal'], is_array($selected) ? array_values(array_map('intval', $selected)) : null);

        return Response::json(['theme' => $result['theme']->toArray(), 'proposal' => $result['proposal']]);
    }

    /** @param array<string,string> $params */
    public function refine(Request $request, array $params): Response
    {
        return Response::json($this->proposals->refine($params['id'], $params['proposal'], (string) $request->input('message', '')), 201);
    }

    /** @param array<string,string> $params */
    public function discard(Request $request, array $params): Response
    {
        return Response::json($this->proposals->discard($params['id'], $params['proposal']));
    }

    /** Renders the proposal's changes; ?selected=0,2 limits them to those change indexes. @param array<string,string> $params */
    public function preview(Request $request, array $params): Response
    {
        $selected = isset($request->query['selected']) ? array_map('intval', array_filter(explode(',', $request->query['selected']), fn(string $part): bool => $part !== '')) : null;
        $theme = $this->proposals->previewTheme($params['id'], $params['proposal'], $selected);

        return Response::html($this->renderer->renderPage($theme, $params['page']));
    }

    private function optional(Request $request, string $key): ?string
    {
        $value = (string) $request->input($key, '');

        return $value === '' ? null : $value;
    }
}
