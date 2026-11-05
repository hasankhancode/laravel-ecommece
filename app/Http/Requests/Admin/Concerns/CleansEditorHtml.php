<?php

namespace App\Http\Requests\Admin\Concerns;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

trait CleansEditorHtml
{
    /**
     * Tags whose whole subtree is thrown away, not just their name.
     */
    private const array DROP_SUBTREE = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form',
    ];

    /**
     * The only tags an edited body may hold, with the only attributes each may carry.
     * The set is what Trix can produce, plus the handful a pasted document may add.
     *
     * @var array<string, list<string>>
     */
    private const array ALLOWED = [
        'p' => [], 'div' => [], 'br' => [], 'span' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'del' => [], 's' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'pre' => [], 'code' => [],
        'a' => ['href'],
    ];

    /**
     * The body arrives as HTML from the editor, so it is rebuilt from an allowlist before it
     * ever reaches validation. Anything the editor could not have produced is dropped, and a
     * `javascript:` link never survives.
     */
    protected function cleanEditorHtml(mixed $html): ?string
    {
        if (! is_string($html) || trim($html) === '') {
            return null;
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="editor-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('editor-root');

        if ($root === null) {
            return null;
        }

        $clean = trim($this->rebuild($root));

        return $clean === '' ? null : $clean;
    }

    /**
     * Walk the tree and write back only allowed tags, allowed attributes and escaped text.
     */
    private function rebuild(DOMNode $node, bool $preformatted = false): string
    {
        $out = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $value = $child->nodeValue;

                if (! $preformatted) {
                    $value = str_replace("\u{00A0}", ' ', $value);
                    $value = preg_replace('/[ \t\r\n]+/u', ' ', $value) ?? $value;
                }

                $out .= htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_SUBTREE, true)) {
                continue;
            }

            if (! isset(self::ALLOWED[$tag])) {
                // Unknown but harmless: keep what it wrapped, drop the wrapper.
                $out .= $this->rebuild($child, $preformatted);

                continue;
            }

            $attributes = '';

            foreach (self::ALLOWED[$tag] as $name) {
                $value = $child->getAttribute($name);

                if ($value === '' || ($name === 'href' && ($value = $this->safeHref($value)) === null)) {
                    continue;
                }

                $attributes .= ' '.$name.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
            }

            $inPre = $preformatted || in_array($tag, ['pre', 'code'], true);

            $out .= "<{$tag}{$attributes}>".$this->rebuild($child, $inPre)."</{$tag}>";
        }

        return $out;
    }

    /**
     * Keep relative links and the three schemes a body may use. Everything else,
     * `javascript:` included, is refused.
     */
    private function safeHref(string $href): ?string
    {
        $href = trim($href);

        if ($href === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        if ($scheme === '') {
            return $href;
        }

        return in_array($scheme, ['http', 'https', 'mailto'], true) ? $href : null;
    }
}
