<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

final class HtmlFormatter
{
    public function format(string $html): string
    {
        $tokens = preg_split('/(<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $depth = 0;
        $raw = false;
        foreach ($tokens as $token) {
            $trim = trim($token);
            if ($trim === '') {
                continue;
            }
            if (str_starts_with($trim, '</')) {
                $depth = max(0, $depth - 1);
                $lines[] = str_repeat('  ', $depth) . $trim;
                if (preg_match('#^</(?:script|style)>#i', $trim)) {
                    $raw = false;
                }
                continue;
            }
            $lines[] = str_repeat('  ', $depth) . $trim;
            if ($raw) {
                continue;
            }
            if (preg_match('#^<(?:!doctype|meta|link|img|input|br|hr)\b|/\s*>$#i', $trim)) {
                continue;
            }
            if (preg_match('#^<(script|style)\b#i', $trim)) {
                $raw = true;
            }
            if (preg_match('#^<[A-Za-z][^>]*>$#', $trim)) {
                $depth++;
            }
        }
        return implode("\n", $lines) . "\n";
    }
}
