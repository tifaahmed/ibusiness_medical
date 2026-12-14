<?php

namespace App\Support;

/**
 * Allow-list cleaner for rich text typed by a MERCHANT (admins' editor HTML is trusted, a merchant's is not:
 * the product page shows it to every visitor). Keeps the editor's own formatting tags and nothing else —
 * no scripts, styles, event handlers, iframes, images or javascript: links.
 */
final class MerchantHtml
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'span'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="mh-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('mh-root');
        if (! $root) {
            return trim(strip_tags($html));
        }
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (! in_array($tag, self::TAGS, true)) {
                    // Scripts/styles vanish with their content; any other unknown tag keeps its (cleaned) text.
                    if (! in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'svg', 'math', 'form'], true)) {
                        self::walk($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                    }
                    $node->removeChild($child);

                    continue;
                }
                self::cleanAttributes($child, $tag);
                self::walk($child);
            } elseif (! $child instanceof \DOMText) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(\DOMElement $el, string $tag): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            $keep = match (true) {
                $tag === 'a' && $name === 'href' => (bool) preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $value),
                $tag === 'a' && in_array($name, ['target', 'rel'], true) => true,
                $tag === 'li' && $name === 'data-list' => in_array($value, ['bullet', 'ordered', 'checked', 'unchecked'], true),
                $name === 'class' => (bool) preg_match('/^(ql-[a-z0-9-]+)( ql-[a-z0-9-]+)*$/', $value),
                default => false,
            };
            if (! $keep) {
                $el->removeAttribute($attr->name);
            }
        }
        if ($tag === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
        }
    }
}
