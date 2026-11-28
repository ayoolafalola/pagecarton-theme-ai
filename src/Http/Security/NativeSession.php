<?php

declare(strict_types=1);

namespace PageCarton\Http\Security;

/** PHP's own session, started lazily with a strict, HTTP-only cookie. */
final class NativeSession implements SessionInterface
{
    public function __construct(private readonly bool $secure = false) {}

    public function get(string $key): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('pc_studio');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $this->secure, 'httponly' => true, 'samesite' => 'Strict']);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }
}
