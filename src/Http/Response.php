<?php

declare(strict_types=1);

namespace PageCarton\Http;

final class Response
{
    /** @param array<string,string> $headers */
    public function __construct(
        public readonly int $status = 200,
        public array $headers = [],
        public readonly string $body = '',
        public readonly ?string $file = null,
        public readonly bool $deleteFileAfterSend = false,
    ) {}

    /** @param array<string,mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self($status, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @param array<string,mixed> $extra */
    public static function error(int $status, string $code, string $message, array $extra = []): self
    {
        return self::json(['error' => ['code' => $code, 'message' => $message] + $extra], $status);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($status, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    /** @param array<string,string> $headers */
    public static function file(string $path, string $contentType, array $headers = [], bool $delete = false): self
    {
        return new self(200, ['Content-Type' => $contentType, 'Content-Length' => (string) filesize($path)] + $headers, '', $path, $delete);
    }

    public static function download(string $path, string $filename, string $contentType = 'application/zip'): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'download';

        return self::file($path, $contentType, ['Content-Disposition' => 'attachment; filename="' . $safe . '"'], true);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    /** Decoded JSON body, for tests. @return array<string,mixed> */
    public function data(): array
    {
        $decoded = json_decode($this->body, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($this->file !== null) {
            readfile($this->file);
            if ($this->deleteFileAfterSend && is_file($this->file)) {
                unlink($this->file);
            }

            return;
        }
        echo $this->body;
    }
}
