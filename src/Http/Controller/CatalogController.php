<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\AI\AIAuditLogger;
use PageCarton\Assets\DemoImages;
use PageCarton\Components\ComponentFieldCatalog;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Templates\ReadyMadeTemplateCatalog;

final class CatalogController
{
    public function __construct(private readonly ReadyMadeTemplateCatalog $templates, private readonly AIAuditLogger $logs) {}

    public function templates(Request $request): Response
    {
        return Response::json(['categories' => $this->templates->categories(), 'templates' => $this->templates->list()]);
    }

    public function demoImages(Request $request): Response
    {
        return Response::json(['images' => DemoImages::list()]);
    }

    public function navigation(Request $request): Response
    {
        return Response::json(NavigationStyle::catalog());
    }

    public function components(Request $request): Response
    {
        return Response::json(['components' => (new ComponentFieldCatalog())->all(), 'post_types' => ComponentFieldCatalog::POST_TYPES]);
    }

    public function collectionStyles(Request $request): Response
    {
        return Response::json((new CollectionStyleRegistry())->catalog());
    }

    public function logs(Request $request): Response
    {
        return Response::json(['logs' => $this->logs->list()]);
    }

    /** @param array<string,string> $params */
    public function log(Request $request, array $params): Response
    {
        return Response::json($this->logs->get($params['id']));
    }
}
