<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Kolom HTML dari CKEditor yang ditampilkan apa adanya ({!! !!}) di situs publik.
 * Saat disimpan hanya tag & atribut keluaran CKEditor yang dipertahankan; script, on*, dan tautan javascript: dibuang.
 */
class HtmlBersih implements CastsAttributes
{
    /** tag => atribut yang boleh (class boleh di semua tag). */
    private const BOLEH = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [], 'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [], 'del' => [], 'sub' => [], 'sup' => [], 'code' => [], 'pre' => [],
        'blockquote' => [], 'ul' => [], 'ol' => ['start', 'reversed'], 'li' => [], 'figure' => [], 'figcaption' => [],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'title', 'width', 'height'], 'oembed' => ['url'],
        'table' => [], 'caption' => [], 'colgroup' => [], 'col' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan', 'scope'],
    ];

    /** Dibuang beserta isinya; tag lain di luar daftar hanya dilepas bungkusnya. */
    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'svg', 'math', 'template', 'noscript', 'title', 'head', 'textarea', 'select', 'xmp', 'noembed', 'noframes', 'plaintext'];

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : static::bersihkan((string) $value);
    }

    public static function bersihkan(string $html): string
    {
        if (! str_contains($html, '<')) {
            return $html;
        }
        $dok = new \DOMDocument;
        $lama = libxml_use_internal_errors(true);
        $dok->loadHTML('<?xml encoding="utf-8"?><html><body><div>' . $html . '</div></body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $badan = $dok->getElementsByTagName('body')->item(0);
        $bungkus = $badan?->firstChild;
        if (! $bungkus) {
            return e(strip_tags($html));
        }
        self::lepas($bungkus);
        self::saring($badan);

        return implode('', array_map(fn ($n) => $dok->saveHTML($n), iterator_to_array($badan->childNodes, false)));
    }

    private static function saring(\DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes, false) as $n) {
            if ($n->nodeType === XML_TEXT_NODE) {
                continue;
            }
            $tag = strtolower($n->nodeName);
            if (! $n instanceof \DOMElement || in_array($tag, self::BUANG, true)) {
                $induk->removeChild($n);
                continue;
            }
            self::saring($n);
            if (! isset(self::BOLEH[$tag])) {
                self::lepas($n);
                continue;
            }
            foreach (iterator_to_array($n->attributes, false) as $a) {
                $nama = strtolower($a->nodeName);
                if (($nama !== 'class' && ! in_array($nama, self::BOLEH[$tag], true))
                    || (in_array($nama, ['href', 'src', 'url'], true) && ! self::urlAman($a->nodeValue, $tag === 'img'))) {
                    $n->removeAttributeNode($a);
                }
            }
        }
    }

    /** http(s), mailto, tel, alamat relatif, dan (khusus gambar) data:image non-SVG. */
    private static function urlAman(string $url, bool $gambar): bool
    {
        $url = preg_replace('/[\x00-\x20]+/', '', $url); // peramban mengabaikan tab/baris baru di "java\tscript:"

        return preg_match('~^(?:https?:|mailto:|tel:|[^:/?#]*(?:[/?#]|$))~i', $url) === 1
            || ($gambar && preg_match('~^data:image/(?:png|jpe?g|gif|webp);~i', $url) === 1);
    }

    /** Ganti elemen dengan isinya. */
    private static function lepas(\DOMNode $n): void
    {
        while ($n->firstChild) {
            $n->parentNode->insertBefore($n->firstChild, $n);
        }
        $n->parentNode->removeChild($n);
    }
}
