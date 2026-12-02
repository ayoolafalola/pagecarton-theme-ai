<?php

declare(strict_types=1);

namespace PageCarton\Context;

use PageCarton\Assets\DemoImages;
use PageCarton\Components\ComponentRegistry;
use PageCarton\Renderer\NavigationStyle;
use PageCarton\Theme\ThemeState;

final class ContextManager
{
    public function __construct(
        private readonly ComponentRegistry $components = new ComponentRegistry(),
        private readonly PageCartonContextProvider $pageCarton = new PageCartonContextProvider(),
    ) {}

    public function forCreate(): array
    {
        return ['governance' => ['return_structured_json_only' => true,'html_generation' => false],'components' => $this->components->manifest()];
    }

    public function forEdit(ThemeState $theme, ?string $pageId = null, ?string $componentId = null): array
    {
        $context = ['site' => $theme->site,'design' => $theme->design,'components' => $this->components->manifest(),'operation_target_format' => ['site field' => 'site.description','design token' => 'design.colors.primary','add page' => 'pages.<new-page-id> with value {id,path,title,description,settings,sections:[{id,type,props}]}','page field' => '<page-id>.title','add component' => '<page-id>.sections','component property' => '<page-id>.<component-id>.props.<property>','rules' => 'Use registered component types and existing IDs. Use dot paths, never slash paths, page., components., or properties.']];
        // Header and navigation design: replace design.navigation with one of these presets' values, or set single keys.
        $context['navigation_style'] = [
            'target' => 'design.navigation',
            'layouts' => array_keys(NavigationStyle::LAYOUTS),
            'backgrounds' => array_keys(NavigationStyle::BACKGROUNDS),
            'link_styles' => array_keys(NavigationStyle::LINK_STYLES),
            'mobile' => array_keys(NavigationStyle::MOBILE),
            'presets' => array_map(fn(string $id) => NavigationStyle::preset($id), array_combine(array_keys(NavigationStyle::PRESETS), array_keys(NavigationStyle::PRESETS))),
            'button' => 'design.navigation.cta {text,url}; empty text hides it',
            'links' => 'navigation.all is the list of {label,path} links',
        ];
        $context['demo_pictures'] = ['usage' => 'To show a bundled demo photo, set assets.demo-<name> to {type:image,demo:<file>,src:assets/demo/<file>,mime_type:image/jpeg,alt} and reference it as asset:demo-<name>', 'files' => array_keys(DemoImages::LIBRARY)];
        if ($pageId !== null) {
            $page = $theme->findPage($pageId);
            if (!$page) {
                throw new \InvalidArgumentException("Page not found: {$pageId}");
            }
            $context['page'] = ['id' => $page->id,'path' => $page->path,'title' => $page->title,'components' => array_map(fn($c) => ['id' => $c->id,'type' => $c->type], $page->sections)];
            if ($componentId !== null) {
                $component = $theme->findComponent($pageId, $componentId);
                if (!$component) {
                    throw new \InvalidArgumentException("Component not found: {$componentId}");
                }
                $context['selected_component'] = $component->toArray();
                $context['component_schema'] = $this->components->get($component->type)->schema();
                $context['target_rules'] = $this->pageCarton->select($component->type, $component->props);
            }
        }
        return $context;
    }
}
