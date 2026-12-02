<?php

declare(strict_types=1);

namespace App\Support;

final class HtmlSanitizer
{
    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $allowed = '<p><br><ul><ol><li><strong><em><b><i><a><h1><h2><h3><h4><blockquote><code><pre>';
        $clean = strip_tags($html, $allowed);
        $clean = preg_replace('/\s(on\w+|style)\s*=\s*("|\').*?\2/i', '', $clean) ?? $clean;
        $clean = preg_replace('/href\s*=\s*("|\')\s*javascript:[^"\']*\1/i', 'href="#"', $clean) ?? $clean;

        return trim($clean);
    }
}
