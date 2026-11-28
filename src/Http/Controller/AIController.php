<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\AIEditService;
use PageCarton\Application\Policy\ComponentDesignPolicy;
use PageCarton\Application\Policy\FullEditPolicy;
use PageCarton\Application\Policy\StyleOnlyPolicy;
use PageCarton\Application\ThemeService;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\PageCarton\CollectionStyleRegistry;

final class AIController
{
    public function __construct(private readonly ThemeService $themes, private readonly AIEditService $ai) {}

    /** @param array<string,string> $params */
    public function create(Request $request, array $params): Response
    {
        $instruction = (string) $request->input('instruction', '');
        $theme = $this->ai->generate($instruction);

        return Response::json($this->themes->create($params['id'], $theme, ['source' => 'ai', 'instruction' => $instruction] + $this->ai->describe())->toArray(), 201);
    }

    /** Applies an AI edit immediately (kept for API clients; the editor uses proposals). @param array<string,string> $params */
    public function edit(Request $request, array $params): Response
    {
        $instruction = (string) $request->input('instruction', '');
        $result = $this->ai->propose($this->themes->load($params['id']), $instruction, new FullEditPolicy(), $this->optional($request, 'page'), $this->optional($request, 'component'));
        if ($result['operations'] === []) {
            throw new \RuntimeException('AI returned no operations.');
        }
        $theme = $this->themes->apply($params['id'], $result['operations'], $request->expectedVersion(), ['source' => 'ai', 'instruction' => $instruction] + $this->ai->describe());

        return Response::json(['theme' => $theme->toArray(), 'operations' => $result['operations']]);
    }

    /** @param array<string,string> $params */
    public function suggestStyle(Request $request, array $params): Response
    {
        $result = $this->ai->propose($this->themes->load($params['id']), (string) $request->input('instruction', ''), new StyleOnlyPolicy(), $this->optional($request, 'page'), $this->optional($request, 'component'));
        if ($result['operations'] === []) {
            throw new \RuntimeException('AI did not return usable style suggestions.');
        }

        return Response::json($result);
    }

    /** @param array<string,string> $params */
    public function componentDesign(Request $request, array $params): Response
    {
        $page = (string) $request->input('page', '');
        $component = (string) $request->input('component', '');
        if ($page === '' || $component === '') {
            throw new \InvalidArgumentException('Page, component and design request are required.');
        }
        $styles = array_column((new CollectionStyleRegistry())->catalog()['styles'], 'id');
        $result = $this->ai->propose($this->themes->load($params['id']), (string) $request->input('instruction', ''), new ComponentDesignPolicy($page, $component, $styles), $page, $component);
        if ($result['operations'] === []) {
            throw new \RuntimeException('AI did not return a usable component design.');
        }

        return Response::json($result);
    }

    private function optional(Request $request, string $key): ?string
    {
        $value = (string) $request->input($key, '');

        return $value === '' ? null : $value;
    }
}
