<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\AI\AIAuditLogger;
use PageCarton\Components\ComponentFieldCatalog;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\PageCarton\CollectionStyleRegistry;
use PageCarton\Templates\ReadyMadeTemplateCatalog;

final class CatalogController
{
    private const CATEGORIES = [
        ['id' => 'ecommerce', 'name' => 'Ecommerce (Online Shop)', 'available' => true],
        ['id' => 'blog', 'name' => 'Blog', 'available' => false],
        ['id' => 'corporate', 'name' => 'Corporate', 'available' => false],
        ['id' => 'personal', 'name' => 'Personal', 'available' => false],
        ['id' => 'landing', 'name' => 'Sales / Landing Page', 'available' => false],
    ];

    public function __construct(private readonly ReadyMadeTemplateCatalog $templates, private readonly AIAuditLogger $logs) {}

    public function templates(Request $request): Response
    {
        return Response::json(['categories' => self::CATEGORIES, 'templates' => $this->templates->list()]);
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
