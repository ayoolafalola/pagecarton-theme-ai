<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use PageCarton\Operations\OperationApplier;
use PageCarton\Renderer\ExportRenderer;
use PageCarton\Theme\ThemeState;

$theme = ThemeState::fromArray([
    'theme' => [
        'name' => 'modern-cybersecurity',
        'version' => 1,
    ],

    'site' => [
        'name' => 'CyberSecure Nigeria',
        'description' => 'Cybersecurity and technology solutions.',
    ],

    'settings' => [
        'colors' => [
            'primary' => '#16324F',
            'secondary' => '#C5A46D',
        ],
    ],

    'pages' => [
        [
            'id' => 'home',
            'path' => '/',
            'title' => 'Home',

            'sections' => [
                [
                    'id' => 'hero_01',
                    'type' => 'hero',

                    'props' => [
                        'heading' =>
                            'Protecting Your Digital Future',

                        'description' =>
                            'Enterprise cybersecurity solutions for modern businesses.',

                        'button' => [
                            'text' => 'Get Started',
                            'url' => '/contact',
                        ],
                    ],
                ],

                [
                    'id' => 'about_01',
                    'type' => 'text',

                    'props' => [
                        'heading' =>
                            'Who We Are',

                        'content' =>
                            'We provide practical cybersecurity and technology solutions for businesses.',
                    ],
                ],
            ],
        ],
    ],
]);

/*
|--------------------------------------------------------------------------
| Show original state
|--------------------------------------------------------------------------
*/

echo PHP_EOL;
echo '===== ORIGINAL THEME =====' . PHP_EOL;
echo PHP_EOL;

echo $theme->toJson();

echo PHP_EOL;
echo PHP_EOL;

/*
|--------------------------------------------------------------------------
| Apply an AI-style operation
|--------------------------------------------------------------------------
*/

$operationApplier = new OperationApplier();

$operationApplier->apply(
    $theme,
    [
        'op' => 'replace',
        'target' => 'home.hero_01.props.heading',
        'value' => 'Building Safer Digital Businesses',
    ],
);

/*
|--------------------------------------------------------------------------
| Add another section
|--------------------------------------------------------------------------
*/

$operationApplier->apply(
    $theme,
    [
        'op' => 'add',
        'target' => 'home.sections',
        'value' => [
            'id' => 'cta_01',
            'type' => 'cta',

            'props' => [
                'heading' =>
                    'Ready to secure your business?',

                'button' => [
                    'text' => 'Contact Us',
                    'url' => '/contact',
                ],
            ],
        ],
    ],
);

/*
|--------------------------------------------------------------------------
| Show modified state
|--------------------------------------------------------------------------
*/

echo '===== MODIFIED THEME =====' . PHP_EOL;
echo PHP_EOL;

echo $theme->toJson();

echo PHP_EOL;
echo PHP_EOL;

/*
|--------------------------------------------------------------------------
| Render HTML
|--------------------------------------------------------------------------
*/

$renderer = new ExportRenderer();

$files = $renderer->render($theme);

echo '===== GENERATED FILES =====' . PHP_EOL;
echo PHP_EOL;

foreach ($files as $filename => $content) {
    echo "FILE: {$filename}" . PHP_EOL;
    echo str_repeat('-', 70) . PHP_EOL;

    echo $content;

    echo PHP_EOL;
    echo str_repeat('=', 70) . PHP_EOL;
}
