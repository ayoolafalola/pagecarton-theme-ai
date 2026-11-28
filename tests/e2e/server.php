<?php

declare(strict_types=1);

// Router for browser tests only: the real studio on a throwaway store, with a scripted AI provider.
// Run with: php -S 127.0.0.1:8799 -t public tests/e2e/server.php

use PageCarton\AI\AIClientFactory;
use PageCarton\AI\AIClientInterface;
use PageCarton\AI\AIRequest;
use PageCarton\AI\AIResponse;
use PageCarton\Http\Request;
use PageCarton\Http\Studio;

$root = dirname(__DIR__, 2);
require $root . '/bootstrap.php';

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($path !== '/' && is_file($root . '/public' . $path)) {
    return false;
}

/** Answers every edit with the same three changes: a hero headline, a color, and one invalid removal. */
$fake = new class implements AIClientInterface {
    public function complete(AIRequest $request): AIResponse
    {
        return new AIResponse(['operations' => [
            ['op' => 'replace', 'target' => 'components.hero.properties.heading', 'value' => 'AI headline for testing', 'after' => null],
            ['op' => 'update', 'target' => 'design.colors.primary', 'value' => '#e11d48', 'after' => null],
            ['op' => 'remove', 'target' => 'home.section_that_does_not_exist', 'value' => null, 'after' => null],
        ]]);
    }
};

$storage = getenv('STUDIO_E2E_STORAGE') ?: sys_get_temp_dir() . '/pagecarton-e2e';
Studio::kernel($storage, ['STUDIO_STORAGE' => 'sqlite'], ai: AIClientFactory::fixed($fake, 'fake', 'scripted-test-model'))
    ->handle(Request::fromGlobals())
    ->send();
