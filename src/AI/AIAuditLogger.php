<?php

declare(strict_types=1);

namespace PageCarton\AI;

final class AIAuditLogger
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the AI log directory.');
        }
    }

    public function record(
        AIRequest $request,
        array $payload,
        ?array $response,
        ?array $result,
        ?\Throwable $error,
        float $startedAt,
    ): void {
        $id = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5));
        $entry = [
            'id' => $id,
            'created_at' => gmdate(DATE_ATOM),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'status' => $error ? 'failed' : 'succeeded',
            'action' => $request->action,
            'model' => (string) ($payload['model'] ?? ''),
            'usage' => self::usage($response),
            'request' => ['instruction' => $request->instruction, 'context' => $request->context, 'payload' => $payload],
            'response' => $response,
            'result' => $result,
            'error' => $error ? ['type' => $error::class, 'message' => $error->getMessage()] : null,
        ];
        $file = $this->directory . '/' . $id . '.json';
        $temporary = $file . '.tmp';
        file_put_contents($temporary, json_encode($entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
        rename($temporary, $file);
    }

    public function list(int $limit = 100): array
    {
        $files = glob($this->directory . '/*.json') ?: [];
        rsort($files, SORT_STRING);
        $logs = [];
        foreach (array_slice($files, 0, max(1, min($limit, 250))) as $file) {
            $entry = json_decode((string) file_get_contents($file), true);
            if (!is_array($entry)) {
                continue;
            }
            $logs[] = array_intersect_key($entry, array_flip(['id', 'created_at', 'duration_ms', 'status', 'action', 'model', 'usage', 'error']));
        }
        return $logs;
    }

    public function get(string $id): array
    {
        if (!preg_match('/^[A-Za-z0-9-]+$/', $id)) {
            throw new \InvalidArgumentException('Invalid AI log ID.');
        }
        $file = $this->directory . '/' . $id . '.json';
        if (!is_file($file)) {
            throw new \RuntimeException('AI log was not found.');
        }
        $entry = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($entry)) {
            throw new \RuntimeException('AI log is invalid.');
        }
        return $entry;
    }

    /**
     * Token counts in a provider-neutral shape (both OpenAI and Anthropic report input_tokens and output_tokens).
     *
     * @param array<string,mixed>|null $response
     * @return array{input_tokens:?int,output_tokens:?int}|null
     */
    private static function usage(?array $response): ?array
    {
        $usage = $response['usage'] ?? null;
        if (!is_array($usage)) {
            return null;
        }

        return [
            'input_tokens' => isset($usage['input_tokens']) ? (int) $usage['input_tokens'] : null,
            'output_tokens' => isset($usage['output_tokens']) ? (int) $usage['output_tokens'] : null,
        ];
    }
}
