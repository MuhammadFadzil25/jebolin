<?php

namespace App\Helpers;

class SanitizerHtmlSoal
{
    private const TAG_DIIZINKAN = '<p><br><strong><b><em><i><u><mark><sub><sup><ul><ol><li><table><thead><tbody><tr><th><td><span>';

    public static function bersihkan(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $bersih = preg_replace(
            '#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is',
            '',
            $html
        ) ?? $html;

        $bersih = preg_replace(
            '#<(script|style|iframe|object|embed)\b[^>]*/?>#is',
            '',
            $bersih
        ) ?? $bersih;

        $bersih = strip_tags($bersih, self::TAG_DIIZINKAN);

        // Hapus seluruh atribut event handler seperti onclick=..., onerror=..., dll.
        $bersih = preg_replace(
            '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
            '',
            $bersih
        ) ?? $bersih;

        // Hapus protokol berbahaya di atribut (javascript:, vbscript:, data:text/html).
        $bersih = preg_replace(
            '/\s+(href|src|action|formaction|xlink:href)\s*=\s*(?:"\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"]*"|\'\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^\']*\'|(?:javascript|vbscript|data\s*:\s*text\/html)[^\s>]*)/i',
            '',
            $bersih
        ) ?? $bersih;

        $bersih = preg_replace('/(javascript|vbscript)\s*:/i', '', $bersih) ?? $bersih;
        $bersih = preg_replace('/data\s*:\s*text\/html/i', '', $bersih) ?? $bersih;

        return trim($bersih);
    }
}
