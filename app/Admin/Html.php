<?php
declare(strict_types=1);

namespace App\Admin;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Очистка HTML из визуального редактора: остаются только безопасные теги и атрибуты
 * (абзацы, заголовки, списки, ссылки, картинки, таблицы). Скрипты, стили и обработчики событий удаляются.
 */
final class Html
{
    private const TAGS = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [],
        'a' => ['href', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
    ];
    /** Удаляются вместе с содержимым. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('root');
        if (!$root) {
            return e(strip_tags($html));
        }
        self::walk($root);
        self::wrapInline($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // Пустые абзацы от редактора
        $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out) ?? $out;
        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }
            self::walk($child);
            if ($tag === 'div' || $tag === 'span' || $tag === 'font' || !isset(self::TAGS[$tag])) {
                // Неизвестный тег — заменяем его содержимым (div из редактора → абзац)
                if ($tag === 'div') {
                    $p = $child->ownerDocument->createElement('p');
                    while ($child->firstChild) {
                        $p->appendChild($child->firstChild);
                    }
                    $node->replaceChild($p, $child);
                } else {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                }
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, self::TAGS[$tag], true)) {
                    $child->removeAttribute($attr->name);
                    continue;
                }
                if (($name === 'href' || $name === 'src') && !self::safeUrl($attr->value)) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener');
            }
        }
    }

    /** Текст и строчные теги верхнего уровня собираем в абзацы: «текст <b>жирный</b>» → <p>…</p>. */
    private static function wrapInline(DOMElement $root): void
    {
        $blocks = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'hr', 'table'];
        $p = null;
        foreach (iterator_to_array($root->childNodes) as $child) {
            $isBlock = $child instanceof DOMElement && in_array(strtolower($child->tagName), $blocks, true);
            if ($isBlock) {
                $p = null;
                continue;
            }
            if ($p === null) {
                if ($child->nodeType === XML_TEXT_NODE && trim($child->textContent) === '') {
                    continue;
                }
                $p = $root->ownerDocument->createElement('p');
                $root->insertBefore($p, $child);
            }
            $p->appendChild($child);
        }
    }

    private static function safeUrl(string $url): bool
    {
        $url = trim($url);
        return (bool) preg_match('#^(https?://|/|\#|mailto:|tel:)#i', $url) && !str_starts_with($url, '//');
    }
}
