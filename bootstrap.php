<?php

declare(strict_types=1);

// Optional dependencies (such as the Anthropic SDK) load through Composer when it has been run.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
spl_autoload_register(static function (string $class): void {
    $prefix = 'PageCarton\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
