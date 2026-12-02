<?php

declare(strict_types=1);

namespace PageCarton\Components;

final class ComponentRegistry
{
    private array $components = [];

    public function __construct(?array $components = null)
    {
        foreach ($components ?? [new HeroComponent(),new TextComponent(),new CtaComponent(),new CollectionComponent(),new CategoryListComponent(),new ProductGridComponent(),new CartComponent(),new HtmlComponent(),new FaqComponent(),new ContactFormComponent(),new SearchComponent()] as $c) {
            $this->register($c);
        }
    }

    public function register(ComponentInterface $component): void
    {
        $this->components[$component->getType()] = $component;
    }

    public function has(string $type): bool
    {
        return isset($this->components[$type]);
    }

    public function get(string $type): ComponentInterface
    {
        if (!$this->has($type)) {
            throw new \InvalidArgumentException("Unknown component type: {$type}");
        }
        return $this->components[$type];
    }

    public function types(): array
    {
        return array_keys($this->components);
    }

    public function manifest(): array
    {
        $out = [];
        foreach ($this->components as $type => $component) {
            $out[$type] = $component->schema();
        }
        return $out;
    }
}
