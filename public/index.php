<?php

declare(strict_types=1);

use PageCarton\Http\Request;
use PageCarton\Http\Studio;

require dirname(__DIR__) . '/bootstrap.php';

// The PHP development server serves real files (the built editor, demo photos) directly.
if (PHP_SAPI === 'cli-server') {
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if ($path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

$secure = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
Studio::kernel(
    dirname(__DIR__) . '/var',
    session: new PageCarton\Http\Security\NativeSession(secure: $secure),
    reportError: static fn(Throwable $error) => error_log((string) $error),
)->handle(Request::fromGlobals())->send();
