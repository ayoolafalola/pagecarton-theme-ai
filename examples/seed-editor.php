<?php

declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
use PageCarton\Application\ThemeService;
use PageCarton\Persistence\JsonThemeRepository;
use PageCarton\Persistence\VersionStore;
use PageCarton\Theme\ThemeState;

$storage = __DIR__ . '/../var';
$service = new ThemeService(new JsonThemeRepository($storage . '/themes'), new VersionStore($storage . '/versions'));
$theme = ThemeState::fromArray(['theme' => ['name' => 'acme','version' => 1,'engine_version' => '1.0.0'],'site' => ['name' => 'Acme Digital','description' => 'Secure digital services.','language' => 'en','locale' => 'en-NG'],'design' => ['colors' => ['primary' => '#2563eb','secondary' => '#0f172a','background' => '#ffffff','text' => '#172033']],'navigation' => [['label' => 'Home','path' => '/'],['label' => 'Services','path' => '/services']],'pages' => [['id' => 'home','path' => '/','title' => 'Home','sections' => [['id' => 'hero_01','type' => 'hero','variant' => 'split','props' => ['heading' => 'Build a safer digital future','description' => 'Practical technology and security for growing businesses.','button' => ['text' => 'Explore services','url' => '/services']]],['id' => 'about_01','type' => 'text','props' => ['heading' => 'Built for ambitious teams','content' => 'We turn complex technology into dependable business outcomes.']]]],['id' => 'services','path' => '/services','title' => 'Services','sections' => [['id' => 'services_01','type' => 'collection','props' => ['heading' => 'Our services','post_type' => 'service','columns' => 3,'pagination' => false]]]]]]);
try {
    $service->create('acme', $theme);
    echo "Created editor theme: acme\n";
} catch (RuntimeException $error) {
    if (str_contains($error->getMessage(), 'already exists')) {
        echo "Editor theme already exists: acme\n";
    } else {
        throw $error;
    }
}
