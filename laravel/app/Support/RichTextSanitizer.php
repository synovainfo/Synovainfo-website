<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitizer for CMS rich text (blog posts, pages, service
 * descriptions...). Parses the HTML into a DOM and rebuilds it keeping ONLY
 * known-safe tags and attributes. Anything else is dropped:
 *
 *   - all event handlers (on*), style attributes, <script>, <iframe>, <svg>,
 *     <form>, <object>, <embed>, <meta>, <link>, <base> ...
 *   - URLs are allowed only for http(s), mailto:, tel:, site-relative
 *     paths and #anchors. javascript:, data:, vbscript: and any entity or
 *     whitespace obfuscation of them are rejected after decoding.
 *
 * The old regex-based version could be bypassed with
 *   <a href=javascript:alert(1)>, <a href="jav&#x61;script:...">,
 *   style="..." and data: URLs.
 */
class RichTextSanitizer
{
    /** tag => allowed attributes */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'sub' => [], 'sup' => [], 'mark' => [], 'small' => [],
        'h1' => ['id'], 'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'h5' => ['id'], 'h6' => ['id'],
        'ul' => [], 'ol' => ['start'], 'li' => [],
        'blockquote' => ['cite'], 'pre' => [], 'code' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'div' => [], 'span' => [],
    ];

    /** Attributes allowed on every tag. */
    private const GLOBAL_ATTRS = ['class'];

    /** Tags removed together with everything inside them. */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'select', 'textarea', 'option', 'meta', 'link', 'base',
        'svg', 'math', 'template', 'noscript', 'title', 'head', 'video', 'audio', 'source', 'track',
    ];

    private const URL_ATTRS = ['href', 'src', 'cite'];

    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = trim($html);
        if ($html === '') {
            return null;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        // The XML encoding hint makes libxml treat input as UTF-8.
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><div id="__rts_root">'.$html.'</div>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__rts_root');
        if (! $root) {
            return null;
        }

        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        $out = trim($out);

        return $out === '' ? null : $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE
                || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
                continue;
            }

            if (! $child instanceof DOMElement) {
                continue; // text nodes are safe; saveHTML escapes them
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unknown tag: keep its (sanitised) children, drop the tag.
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
            self::walk($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ALLOWED[$tag], self::GLOBAL_ATTRS);

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = $attr->nodeValue ?? '';

            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if (in_array($name, self::URL_ATTRS, true) && ! self::isSafeUrl($value, $tag === 'img')) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if ($name === 'class' && ! preg_match('/^[A-Za-z0-9 _:\/\-\[\]\.]{0,200}$/', $value)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if (in_array($name, ['width', 'height', 'colspan', 'rowspan', 'start'], true) && ! ctype_digit($value)) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'a') {
            $target = strtolower((string) $el->getAttribute('target'));
            if ($target !== '' && $target !== '_blank') {
                $el->removeAttribute('target');
            }
            if ($el->getAttribute('target') === '_blank') {
                // Prevent reverse-tabnabbing.
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    private static function isSafeUrl(string $url, bool $isImage): bool
    {
        // DOM already decoded entities; strip whitespace/control chars that
        // browsers ignore inside scheme names ("java\tscript:").
        $probe = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if ($probe === '') {
            return false;
        }

        // Relative URL, anchor or protocol-relative path.
        if (str_starts_with($probe, '/') || str_starts_with($probe, '#') || str_starts_with($probe, '?')) {
            return ! str_starts_with($probe, '//') || $isImage;
        }

        // No scheme at all ("images/x.png", "page.html").
        if (! preg_match('/^[a-z][a-z0-9+.\-]*:/', $probe)) {
            return true;
        }

        $allowed = $isImage ? ['http:', 'https:'] : ['http:', 'https:', 'mailto:', 'tel:'];
        foreach ($allowed as $scheme) {
            if (str_starts_with($probe, $scheme)) {
                return true;
            }
        }

        return false;
    }
}
