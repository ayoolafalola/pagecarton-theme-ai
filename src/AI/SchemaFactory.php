<?php

declare(strict_types=1);

namespace PageCarton\AI;

final class SchemaFactory
{
    public static function operations(): array
    {
        return ['type' => 'object','properties' => ['operations' => ['type' => 'array','items' => ['type' => 'object','properties' => ['op' => ['type' => 'string','enum' => ['replace','update','add','remove','move']],'target' => ['type' => 'string'],'value_json' => ['type' => 'string','description' => 'JSON-encoded operation value; use null for operations without a value.'],'after' => ['type' => ['string','null']]],'required' => ['op','target','value_json','after'],'additionalProperties' => false]]],'required' => ['operations'],'additionalProperties' => false];
    }

    public static function themeState(): array
    {
        $theme = self::object(['name' => ['type' => 'string'],'version' => ['type' => 'integer'],'engine_version' => ['type' => 'string']]);
        $site = self::object(['name' => ['type' => 'string'],'description' => ['type' => 'string'],'language' => ['type' => 'string'],'locale' => ['type' => 'string']]);
        $navigation = self::object(['label' => ['type' => 'string'],'path' => ['type' => 'string']]);
        $component = self::object(['id' => ['type' => 'string'],'type' => ['type' => 'string','enum' => ['hero','text','cta','collection','category-list','product-grid','cart','html']],'variant' => ['type' => ['string','null']],'content_ref' => ['type' => ['string','null']],'props_json' => ['type' => 'string','description' => 'JSON object containing only properties valid for this component type.']]);
        $page = self::object(['id' => ['type' => 'string'],'path' => ['type' => 'string'],'title' => ['type' => 'string'],'description' => ['type' => 'string'],'settings_json' => ['type' => 'string','description' => 'JSON object for semantic page settings; use {} when empty.'],'sections' => ['type' => 'array','items' => $component]]);
        return self::object(['theme' => $theme,'site' => $site,'settings_json' => ['type' => 'string','description' => 'JSON object; use {} when empty.'],'design_json' => ['type' => 'string','description' => 'JSON design tokens object.'],'navigation' => ['type' => 'array','items' => $navigation],'assets_json' => ['type' => 'string','description' => 'JSON object; normally {} because AI must not invent binary assets.'],'content_json' => ['type' => 'string','description' => 'JSON object for reusable content; use {} when empty.'],'pages' => ['type' => 'array','items' => $page]]);
    }

    private static function object(array $properties): array
    {
        return ['type' => 'object','properties' => $properties,'required' => array_keys($properties),'additionalProperties' => false];
    }
}
