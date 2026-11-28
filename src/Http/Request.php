<?php

declare(strict_types=1);

namespace PageCarton\Http;

final class Request
{
    /** @var array<string,mixed>|null */
    private ?array $decoded = null;

    /**
     * @param array<string,string> $query
     * @param array<string,string> $headers lower-case names
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $headers = [],
        public readonly string $body = '',
        public readonly string $clientIp = '',
    ) {}

    public static function fromGlobals(): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with((string) $key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'),
            array_map('strval', array_filter($_GET, 'is_scalar')),
            $headers,
            (string) file_get_contents('php://input'),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<string,mixed> the JSON body; an empty body reads as {} */
    public function json(): array
    {
        if ($this->decoded !== null) {
            return $this->decoded;
        }
        $decoded = json_decode($this->body === '' ? '{}' : $this->body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('JSON request body must be an object.');
        }

        return $this->decoded = $decoded;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->json()[$key] ?? $default;
    }

    /** The optional expected_version a client sends to guard against overwriting newer changes. */
    public function expectedVersion(): ?int
    {
        $value = $this->json()['expected_version'] ?? $this->query['expected_version'] ?? null;

        return $value === null || $value === '' ? null : (int) $value;
    }

    public function isSafeMethod(): bool
    {
        return in_array($this->method, ['GET', 'HEAD', 'OPTIONS'], true);
    }
}
