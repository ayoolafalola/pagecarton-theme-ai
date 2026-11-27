<?php

declare(strict_types=1);

namespace PageCarton\PageCarton;

final class TemplateRules
{
    public const CONTENT_ANCHOR = '<section data-pc-all-sections="1" data-pc-section-name="template-section-1"></section>';

    public function hasContentAnchor(string $html): bool
    {
        return substr_count($html, 'data-pc-all-sections="1"') === 1;
    }

    public function hasEmptyContentAnchor(string $html): bool
    {
        $document = $this->document($html);
        if (!$document) {
            return false;
        }
        $xpath = new \DOMXPath($document);
        $nodes = $xpath->query('//*[@data-pc-all-sections="1"]');
        if (!$nodes || $nodes->length !== 1) {
            return false;
        }
        $anchor = $nodes->item(0);
        if (!$anchor || strtolower($anchor->nodeName) !== 'section') {
            return false;
        }
        foreach ($anchor->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE || trim((string) $child->textContent) !== '') {
                return false;
            }
        }
        return true;
    }

    public function rootEditableSections(string $html): array
    {
        $document = $this->document($html);
        if (!$document) {
            return [];
        }
        $xpath = new \DOMXPath($document);
        $sections = [];
        foreach ($xpath->query('/html/body/*[@data-pc-section-name]') ?: [] as $node) {
            $sections[] = (string) $node->getAttribute('data-pc-section-name');
        }
        return $sections;
    }

    public function hasNestedEditableSections(string $html): bool
    {
        $document = $this->document($html);
        if (!$document) {
            return true;
        }
        $xpath = new \DOMXPath($document);
        return ($xpath->query('/html/body//*[@data-pc-section-name][not(parent::body)]')?->length ?? 0) > 0;
    }

    public function hasCompatibleRootOrder(string $html): bool
    {
        $document = $this->document($html);
        if (!$document) {
            return false;
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body) {
            return false;
        }
        $seenHeader = false;
        $seenSection = false;
        $seenFooter = false;
        foreach ($body->childNodes as $node) {
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $tag = strtolower($node->nodeName);
            if ($tag === 'header') {
                if ($seenHeader || $seenSection || $seenFooter) {
                    return false;
                }
                $seenHeader = true;
                continue;
            }
            if ($node->hasAttribute('data-pc-section-name')) {
                if (!$seenHeader || $seenFooter || $tag !== 'section') {
                    return false;
                }
                $seenSection = true;
                continue;
            }
            if ($tag === 'footer') {
                if (!$seenHeader || $seenFooter) {
                    return false;
                }
                $seenFooter = true;
            }
        }
        return $seenHeader && $seenFooter;
    }

    private function document(string $html): ?\DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $loaded = $document->loadHTML($html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $loaded ? $document : null;
    }
}
