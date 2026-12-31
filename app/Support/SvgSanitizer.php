<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

class SvgSanitizer
{
    /**
     * @var list<string>
     */
    private const FORBIDDEN_TAGS = [
        'script',
        'foreignobject',
        'iframe',
        'object',
        'embed',
        'applet',
        'meta',
        'link',
        'base',
        'form',
        'input',
        'textarea',
        'button',
        'handler',
        'audio',
        'video',
    ];

    public static function isSafe(string $content): bool
    {
        $trimmed = trim($content);
        if ($trimmed === '' || str_contains($content, "\0")) {
            return false;
        }

        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $content) === 1) {
            return false;
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument;
            $loaded = $dom->loadXML($trimmed, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $loaded || ! $dom->documentElement instanceof DOMElement) {
                return false;
            }

            if (strtolower((string) $dom->documentElement->localName) !== 'svg') {
                return false;
            }

            $elements = $dom->getElementsByTagName('*');
            foreach ($elements as $element) {
                if (! $element instanceof DOMElement) {
                    continue;
                }

                $tagName = strtolower((string) $element->localName);
                if (in_array($tagName, self::FORBIDDEN_TAGS, true)) {
                    return false;
                }

                if ($element->hasAttributes()) {
                    foreach ($element->attributes as $attribute) {
                        $attrName = strtolower((string) $attribute->name);
                        $attrLocalName = strtolower((string) $attribute->localName);

                        if (str_starts_with($attrName, 'on') || str_starts_with($attrLocalName, 'on')) {
                            return false;
                        }

                        $attrValue = (string) $attribute->value;
                        $normalized = strtolower((string) preg_replace('/[\s\x00-\x1F]+/', '', html_entity_decode($attrValue, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                        if (
                            str_contains($normalized, 'javascript:')
                            || str_contains($normalized, 'vbscript:')
                            || str_contains($normalized, 'data:text/html')
                            || str_contains($normalized, 'data:application/')
                            || str_contains($normalized, 'expression(')
                        ) {
                            return false;
                        }
                    }
                }
            }

            return true;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
