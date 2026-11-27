<?php

declare(strict_types=1);

namespace PageCarton\AI;

final class OpenAIResponsesClient implements AIClientInterface
{
    /** @param null|callable(array):array $transport */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gpt-4o-mini',
        private readonly mixed $transport = null,
        private readonly string $endpoint = 'https://api.openai.com/v1/responses',
        private readonly ?AIAuditLogger $logger = null,
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('OpenAI API key cannot be empty.');
        }
    }

    public function complete(AIRequest $request): AIResponse
    {
        $schema = $request->schema !== [] ? $request->schema : ($request->action === 'edit_theme' ? SchemaFactory::operations() : SchemaFactory::themeState());
        $payload = ['model' => $this->model,'store' => false,'instructions' => 'You author structured website state. Return only data matching the supplied JSON schema. Never generate HTML, PHP, widget syntax, files, credentials, or ZIP data.','input' => [['role' => 'user','content' => [['type' => 'input_text','text' => json_encode(['action' => $request->action,'instruction' => $request->instruction,'context' => $request->context], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],'text' => ['format' => ['type' => 'json_schema','name' => $request->action,'strict' => true,'schema' => $schema]]];
        $started = microtime(true);
        $response = null;
        $data = null;
        try {
            $response = $this->transport !== null ? ($this->transport)($payload) : $this->send($payload);
            $data = $this->extract($response);
            if ($request->action === 'create_site') {
                $data = $this->normalizeTheme($data);
            }
            if ($request->action === 'edit_theme') {
                $data = $this->decodeOperations($data);
            }
            $this->log($request, $payload, $response, $data, null, $started);
            return new AIResponse($data);
        } catch (\Throwable $error) {
            $this->log($request, $payload, $response, $data, $error, $started);
            throw $error;
        }
    }

    private function send(array $payload): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('The cURL extension is required.');
        }
        $curl = curl_init($this->endpoint);
        curl_setopt_array($curl, [CURLOPT_POST => true,CURLOPT_RETURNTRANSFER => true,CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->apiKey,'Content-Type: application/json'],CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),CURLOPT_TIMEOUT => 90]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false || $error !== '') {
            throw new \RuntimeException('OpenAI request failed: ' . $error);
        }
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('OpenAI API error ' . $status . ': ' . ($decoded['error']['message'] ?? 'Unknown error'));
        }
        return $decoded;
    }

    private function extract(array $response): array
    {
        if (($response['status'] ?? 'completed') !== 'completed') {
            throw new \RuntimeException('OpenAI response did not complete: ' . ($response['status'] ?? 'unknown'));
        }
        foreach ($response['output'] ?? [] as $item) {
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? '') === 'refusal') {
                    throw new \RuntimeException('OpenAI refused the request: ' . ($content['refusal'] ?? 'No reason supplied'));
                }
                if (($content['type'] ?? '') === 'output_text') {
                    if (isset($content['parsed']) && is_array($content['parsed'])) {
                        return $content['parsed'];
                    }
                    return json_decode((string) ($content['text'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
                }
            }
        }
        throw new \RuntimeException('OpenAI response contained no structured output.');
    }

    private function normalizeTheme(array $data): array
    {
        if (isset($data['theme_json'])) {
            $data = json_decode((string) $data['theme_json'], true, 512, JSON_THROW_ON_ERROR);
        }
        if (isset($data['themeState']) && is_array($data['themeState'])) {
            $data = $data['themeState'];
        }
        foreach (['settings','design','assets','content'] as $key) {
            $encoded = $key . '_json';
            if (array_key_exists($encoded, $data)) {
                $data[$key] = $this->decodeObject((string) $data[$encoded], $encoded);
                unset($data[$encoded]);
            }
        }
        foreach ($data['pages'] ?? [] as $pageIndex => $page) {
            if (array_key_exists('settings_json', $page)) {
                $data['pages'][$pageIndex]['settings'] = $this->decodeObject((string) $page['settings_json'], 'pages.settings_json');
                unset($data['pages'][$pageIndex]['settings_json']);
            }
            foreach ($page['sections'] ?? [] as $sectionIndex => $section) {
                $data['pages'][$pageIndex]['sections'][$sectionIndex]['props'] = $this->decodeObject((string) ($section['props_json'] ?? '{}'), 'sections.props_json');
                unset($data['pages'][$pageIndex]['sections'][$sectionIndex]['props_json']);
                if (array_key_exists('content_ref', $section)) {
                    $data['pages'][$pageIndex]['sections'][$sectionIndex]['contentRef'] = $section['content_ref'];
                    unset($data['pages'][$pageIndex]['sections'][$sectionIndex]['content_ref']);
                }
            }
        }
        if (!isset($data['theme']) || !is_array($data['theme'])) {
            throw new \RuntimeException('AI creation response did not contain the required theme definition.');
        }
        return $data;
    }

    private function decodeObject(string $json, string $field): array
    {
        $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($value)) {
            throw new \RuntimeException("AI field {$field} must contain a JSON object.");
        }
        return $value;
    }

    private function decodeOperationValue(array $operation): mixed
    {
        $raw = trim((string) ($operation['value_json'] ?? 'null'));
        try {
            return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            $op = (string) ($operation['op'] ?? '');
            $target = (string) ($operation['target'] ?? '');
            $container = $this->firstJsonContainer($raw);
            if ($container !== null) {
                try {
                    return json_decode($container, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                }
            }
            if (in_array($op, ['replace','update'], true) && !str_starts_with($raw, '{') && !str_starts_with($raw, '[')) {
                return trim($raw, " \t\n\r\0\x0B\"'");
            }
            throw new \RuntimeException("AI returned an invalid value for {$target}: expected valid JSON.", 0, $error);
        }
    }

    private function decodeOperations(array $data): array
    {
        $decoded = [];
        $lastError = null;
        foreach ($data['operations'] ?? [] as $operation) {
            try {
                if (array_key_exists('value_json', $operation)) {
                    $operation['value'] = $this->decodeOperationValue($operation);
                    unset($operation['value_json']);
                }
                $decoded[] = $operation;
            } catch (\RuntimeException $error) {
                $lastError = $error;
            }
        }
        if ($decoded === [] && $lastError !== null) {
            throw $lastError;
        }
        $data['operations'] = $decoded;
        return $data;
    }

    private function firstJsonContainer(string $raw): ?string
    {
        if ($raw === '' || ($raw[0] !== '{' && $raw[0] !== '[')) {
            return null;
        }
        $open = $raw[0];
        $close = $open === '{' ? '}' : ']';
        $depth = 0;
        $quoted = false;
        $escaped = false;
        $length = strlen($raw);
        for ($i = 0;$i < $length;$i++) {
            $char = $raw[$i];
            if ($quoted) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($char === '\\') {
                    $escaped = true;
                    continue;
                }
                if ($char === '"') {
                    $quoted = false;
                }
                continue;
            }
            if ($char === '"') {
                $quoted = true;
                continue;
            }
            if ($char === $open) {
                $depth++;
            } elseif ($char === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($raw, 0, $i + 1);
                }
            }
        }
        return null;
    }

    private function log(
        AIRequest $request,
        array $payload,
        ?array $response,
        ?array $result,
        ?\Throwable $error,
        float $started,
    ): void {
        if (!$this->logger) {
            return;
        }
        try {
            $this->logger->record($request, $payload, $response, $result, $error, $started);
        } catch (\Throwable) {
        }
    }
}
