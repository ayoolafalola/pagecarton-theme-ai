<?php

declare(strict_types=1);

namespace PageCarton\Http\Security;

interface SessionInterface
{
    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    /** Issues a new session id, keeping the data, so a pre-login id cannot be reused after login. */
    public function regenerate(): void;
}
