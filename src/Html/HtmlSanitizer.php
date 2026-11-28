<?php

declare(strict_types=1);

namespace PageCarton\Html;

/**
 * Allow-list sanitizer for user-authored HTML fragments.
 *
 * Elements not on the list are unwrapped (their text is kept); elements that can run code or
 * pull in other documents are dropped with their content. Only listed attributes survive, and
 * link targets must be relative or use http, https, mailto or tel.
 */
final class HtmlSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'a', 'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'cite', 'code',
        'dd', 'del', 'details', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure', 'footer', 'h1', 'h2',
        'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'img', 'ins', 'kbd', 'li', 'mark', 'nav', 'ol', 'p',
        'pre', 'q', 's', 'section', 'small', 'span', 'strong', 'sub', 'summary', 'sup', 'table', 'tbody',
        'td', 'tfoot', 'th', 'thead', 'time', 'tr', 'u', 'ul',
    ];

    /** Removed together with everything inside them. */
    private const DROPPED_ELEMENTS = [
        'applet', 'audio', 'base', 'button', 'canvas', 'embed', 'form', 'frame', 'frameset', 'iframe',
        'input', 'link', 'math', 'meta', 'noscript', 'object', 'option', 'script', 'select', 'source',
        'style', 'svg', 'template', 'textarea', 'title', 'video',
    ];

    private const GLOBAL_ATTRIBUTES = ['class', 'id', 'title', 'lang', 'dir', 'role'];

    private const ELEMENT_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'time' => ['datetime'],
        'ol' => ['start', 'reversed'],
        'blockquote' => ['cite'],
        'q' => ['cite'],
        'details' => ['open'],
    ];

    private const URL_ATTRIBUTES = ['href', 'src', 'cite'];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $document = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="pc-sanitize-root">' . $html . '</div></body></html>';
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $document->getElementById('pc-sanitize-root');
        if ($root === null) {
            return '';
        }
        $this->cleanChildren($root);

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= (string) $document->saveHTML($child);
        }

        return $output;
    }

    private function cleanChildren(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof \DOMText) {
                continue;
            }
            if (!$node instanceof \DOMElement) {
                // Comments, processing instructions and CDATA never reach the output.
                $parent->removeChild($node);
                continue;
            }
            $name = strtolower($node->tagName);
            if (in_array($name, self::DROPPED_ELEMENTS, true)) {
                $parent->removeChild($node);
                continue;
            }
            $this->cleanChildren($node);
            if (!in_array($name, self::ALLOWED_ELEMENTS, true)) {
                while ($node->firstChild !== null) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }
            $this->cleanAttributes($node, $name);
        }
    }

    private function cleanAttributes(\DOMElement $element, string $name): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRIBUTES, self::ELEMENT_ATTRIBUTES[$name] ?? []);
        foreach (iterator_to_array($element->attributes) as $attribute) {
            /** @var \DOMAttr $attribute */
            $attr = strtolower($attribute->name);
            $keep = in_array($attr, $allowed, true) || str_starts_with($attr, 'aria-') || (str_starts_with($attr, 'data-') && !str_starts_with($attr, 'data-pc-'));
            if ($keep && in_array($attr, self::URL_ATTRIBUTES, true)) {
                $keep = $this->isSafeUrl($attribute->value);
            }
            if (!$keep) {
                $element->removeAttribute($attribute->name);
            }
        }
        if ($name === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeUrl(string $url): bool
    {
        // Browsers ignore control characters and whitespace inside a scheme, so strip them before checking.
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (!preg_match('/^([a-z][a-z0-9+.-]*):/', $normalized, $match)) {
            return true;
        }

        return in_array($match[1], ['http', 'https', 'mailto', 'tel'], true);
    }
}
