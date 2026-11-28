<?php

declare(strict_types=1);

namespace PageCarton\AI;

/** Provider-neutral decoding of the structured output both AI clients request. */
final class StructuredOutputDecoder
{
    public const INSTRUCTIONS = 'You author structured website state. Return only data matching the supplied JSON schema. Never generate HTML, PHP, widget syntax, files, credentials, or ZIP data.';

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function decode(string $action, array $data): array
    {
        return match ($action) {
            'create_site' => $this->normalizeTheme($data),
            'edit_theme' => $this->decodeOperations($data),
            default => $data,
        };
    }

    /**
     * Turns a create_site response (JSON-encoded sub-objects for strict schemas) into ThemeState data.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function normalizeTheme(array $data): array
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

    /**
     * Decodes each operation's value_json; keeps the valid ones and throws only when none are valid.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function decodeOperations(array $data): array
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
}
