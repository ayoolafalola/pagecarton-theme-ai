<?php

declare(strict_types=1);

namespace PageCarton\Theme;

use InvalidArgumentException;

class ThemePage
{
    public string $id;

    public string $path;

    public string $title;

    public string $description;

    public array $settings;

    /** @var ThemeComponent[] */
    public array $sections;

    public function __construct(
        string $id,
        string $path,
        string $title,
        array $sections = [],
        string $description = '',
        array $settings = [],
    ) {
        if ($id === '') {
            throw new InvalidArgumentException('Page ID cannot be empty.');
        }

        $this->id = $id;
        $this->path = $path;
        $this->title = $title;
        $this->sections = $sections;
        $this->description = $description;
        $this->settings = $settings;
    }

    public static function fromArray(array $data): self
    {
        $sections = [];

        foreach (($data['sections'] ?? []) as $section) {
            if ($section instanceof ThemeComponent) {
                $sections[] = $section;
                continue;
            }

            $sections[] = ThemeComponent::fromArray($section);
        }

        return new self(
            (string) ($data['id'] ?? ''),
            (string) ($data['path'] ?? '/'),
            (string) ($data['title'] ?? ''),
            $sections,
            (string) ($data['description'] ?? ''),
            $data['settings'] ?? [],
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'title' => $this->title,
            'description' => $this->description,
            'settings' => $this->settings,
            'sections' => array_map(
                static fn(ThemeComponent $component) => $component->toArray(),
                $this->sections,
            ),
        ];
    }
}
