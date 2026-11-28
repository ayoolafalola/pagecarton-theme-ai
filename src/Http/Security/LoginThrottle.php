<?php

declare(strict_types=1);

namespace PageCarton\Http\Security;

/** Limits failed logins per client address, stored on disk so a fresh session cookie does not reset it. */
final class LoginThrottle
{
    public function __construct(
        private readonly string $directory,
        private readonly int $maxFailures = 5,
        private readonly int $windowSeconds = 900,
    ) {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the login throttle directory.');
        }
    }

    public function isBlocked(string $client, ?int $now = null): bool
    {
        return count($this->recentFailures($client, $now ?? time())) >= $this->maxFailures;
    }

    public function recordFailure(string $client, ?int $now = null): void
    {
        $now ??= time();
        $failures = $this->recentFailures($client, $now);
        $failures[] = $now;
        file_put_contents($this->path($client), json_encode($failures, JSON_THROW_ON_ERROR), LOCK_EX);
    }

    public function clear(string $client): void
    {
        $path = $this->path($client);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /** @return list<int> */
    private function recentFailures(string $client, int $now): array
    {
        $path = $this->path($client);
        if (!is_file($path)) {
            return [];
        }
        $failures = json_decode((string) file_get_contents($path), true);

        return array_values(array_filter(is_array($failures) ? $failures : [], fn($time) => is_int($time) && $time > $now - $this->windowSeconds));
    }

    private function path(string $client): string
    {
        return rtrim($this->directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . hash('sha256', $client) . '.json';
    }
}
