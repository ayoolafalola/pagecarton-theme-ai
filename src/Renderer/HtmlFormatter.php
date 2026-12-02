<?php

declare(strict_types=1);

namespace PageCarton\Renderer;

final class HtmlFormatter
{
    public function format(string $html): string
    {
        // Script and style blocks are kept whole: their contents may contain "<" and ">" that are not tags.
        $tokens = preg_split('#(<(script|style)\b[^>]*>.*?</\2\s*>|<[^>]+>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $depth = 0;
        $skipName = false;
        foreach ($tokens as $token) {
            if ($skipName) {
                // PREG_SPLIT_DELIM_CAPTURE also returns the inner (script|style) group; drop it.
                $skipName = false;
                if (in_array(strtolower($token), ['script', 'style'], true)) {
                    continue;
                }
            }
            $trim = trim($token);
            if ($trim === '') {
                continue;
            }
            if (preg_match('#^<(script|style)\b[^>]*>.*</\1\s*>$#is', $trim)) {
                $lines[] = str_repeat('  ', $depth) . $trim;
                $skipName = true;
                continue;
            }
            if (str_starts_with($trim, '</')) {
                $depth = max(0, $depth - 1);
                $lines[] = str_repeat('  ', $depth) . $trim;
                continue;
            }
            $lines[] = str_repeat('  ', $depth) . $trim;
            if (preg_match('#^<(?:!doctype|meta|link|img|input|br|hr)\b|/\s*>$#i', $trim)) {
                continue;
            }
            if (preg_match('#^<[A-Za-z][^>]*>$#', $trim)) {
                $depth++;
            }
        }
        return implode("\n", $lines) . "\n";
    }
}
