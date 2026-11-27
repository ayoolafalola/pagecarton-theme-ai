<?php

declare(strict_types=1);

namespace PageCarton\Tests\Support;

use PageCarton\AI\AIAuditLogger;
use PageCarton\AI\OpenAIResponsesClient;
use PageCarton\Operations\OperationApplier;
use PageCarton\Theme\ThemeState;

final class Fixtures
{
    /** A two-page theme (home + services collection) exactly as authored, before any edits. */
    public static function baseTheme(): ThemeState
    {
        return ThemeState::fromArray([
            'theme' => ['name' => 'test', 'version' => 1],
            'site' => ['name' => 'Acme', 'language' => 'en'],
            'settings' => ['dependencies' => ['bootstrap'], 'post_viewer' => true, 'post_viewer_types' => ['service']],
            'design' => ['colors' => ['primary' => '#123456']],
            'navigation' => [['label' => 'Home', 'path' => '/'], ['label' => 'Services', 'path' => '/services']],
            'pages' => [
                [
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'description' => 'Welcome',
                    'sections' => [
                        ['id' => 'hero_01', 'type' => 'hero', 'variant' => 'split', 'props' => ['heading' => 'Hello', 'button' => ['text' => 'Go', 'url' => '/services']]],
                        ['id' => 'text_01', 'type' => 'text', 'props' => ['content' => 'Copy']],
                    ],
                ],
                [
                    'id' => 'services',
                    'path' => '/services',
                    'title' => 'Services',
                    'settings' => ['page_options' => ['module']],
                    'sections' => [
                        ['id' => 'services_01', 'type' => 'collection', 'props' => ['heading' => 'Services', 'post_type' => 'service', 'columns' => 3, 'pagination' => true, 'page_size' => 9]],
                    ],
                ],
            ],
        ]);
    }

    /** The base theme after a typical editing session: hero heading changed to "Changed" and text_01 moved to the top. */
    public static function theme(): ThemeState
    {
        $theme = self::baseTheme();
        (new OperationApplier())->applyMany($theme, [
            ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Changed'],
            ['op' => 'move', 'target' => 'home.text_01', 'after' => '__first__'],
        ]);

        return $theme;
    }

    /**
     * An OpenAI client whose transport returns $outputText as the model's structured output.
     *
     * @param array<string,mixed>|null $captured receives the request payload
     */
    public static function aiClient(string $outputText, ?array &$captured = null, ?AIAuditLogger $logger = null, string $key = 'test-key'): OpenAIResponsesClient
    {
        $transport = function (array $payload) use ($outputText, &$captured): array {
            $captured = $payload;

            return ['status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => $outputText]]]]];
        };

        return new OpenAIResponsesClient($key, 'gpt-4o-mini', $transport, logger: $logger);
    }

    /** @param list<array<string,mixed>> $operations */
    public static function operationsJson(array $operations): string
    {
        return json_encode(['operations' => $operations], JSON_THROW_ON_ERROR);
    }

    public static function tempDir(string $prefix): string
    {
        $dir = sys_get_temp_dir() . '/' . $prefix . '-' . bin2hex(random_bytes(4));
        mkdir($dir, 0775, true);

        return $dir;
    }

    public static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }

    public static function pixelPng(string $path): string
    {
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        return $path;
    }
}
