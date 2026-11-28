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
        $payload = ['model' => $this->model,'store' => false,'instructions' => StructuredOutputDecoder::INSTRUCTIONS,'input' => [['role' => 'user','content' => [['type' => 'input_text','text' => json_encode(['action' => $request->action,'instruction' => $request->instruction,'context' => $request->context], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],'text' => ['format' => ['type' => 'json_schema','name' => $request->action,'strict' => true,'schema' => $schema]]];
        $started = microtime(true);
        $response = null;
        $data = null;
        try {
            $response = $this->transport !== null ? ($this->transport)($payload) : $this->send($payload);
            $data = $this->extract($response);
            $data = (new StructuredOutputDecoder())->decode($request->action, $data);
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
