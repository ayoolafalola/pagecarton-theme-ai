<?php

declare(strict_types=1);

namespace PageCarton\AI;

use PageCarton\Theme\ThemePage;
use PageCarton\Theme\ThemeState;
use PageCarton\Validation\ThemeValidator;

final class ThemeGenerator
{
    public function __construct(
        private readonly AIClientInterface $client,
        private readonly ThemeValidator $validator = new ThemeValidator(),
    ) {}

    public function generate(string $instruction, array $context = []): ThemeState
    {
        $response = $this->client->complete(new AIRequest('create_site', $instruction, $context, SchemaFactory::themeState()));
        $theme = ThemeState::fromArray($response->data);
        $this->reconcileNavigation($theme);
        $this->validator->validate($theme)->throwIfInvalid();
        return $theme;
    }

    private function reconcileNavigation(ThemeState $theme): void
    {
        foreach ($theme->navigation as $item) {
            $path = (string) ($item['path'] ?? '');
            if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
                continue;
            }
            $exists = false;
            foreach ($theme->pages as $page) {
                if ($page->path === $path) {
                    $exists = true;
                    break;
                }
            }
            if ($exists) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            $id = $path === '/' ? 'home' : $this->slug(trim($path, '/'));
            if ($id === '') {
                $id = 'page';
            }
            $base = $id;
            $suffix = 2;
            while ($theme->findPage($id)) {
                $id = $base . '-' . $suffix++;
            }
            $title = $label !== '' ? $label : ucwords(str_replace('-', ' ', $id));
            $theme->pages[] = ThemePage::fromArray(['id' => $id,'path' => $path,'title' => $title,'description' => '','settings' => [],'sections' => [['id' => $id . '_hero','type' => 'hero','variant' => 'centered','props' => ['heading' => $title,'description' => 'Learn more about ' . $title . '.'],'children' => []],['id' => $id . '_content','type' => 'text','props' => ['heading' => $title,'content' => 'Add your ' . $title . ' content here.'],'children' => []]]]);
        }
        if ($theme->navigation === []) {
            foreach ($theme->pages as $page) {
                $theme->navigation[] = ['label' => $page->title,'path' => $page->path];
            }
        }
    }

    private function slug(string $value): string
    {
        $slug = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value));
        return trim($slug, '-');
    }
}
