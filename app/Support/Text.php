<?php

declare(strict_types=1);

namespace App\Support;

final class Text
{
    public static function plain(string $value, int $limit = 3000): string
    {
        $plain = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace("/[ \t]+/", ' ', $plain) ?? $plain;
        $plain = preg_replace("/\n{3,}/", "\n\n", $plain) ?? $plain;
        $plain = trim($plain);

        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        return rtrim(mb_substr($plain, 0, $limit));
    }

    public static function redact(string $message): string
    {
        $message = preg_replace('/(api[_-]?key|app_key|token|password|secret|authorization)=([^&\s]+)/i', '$1=***', $message) ?? $message;
        $message = preg_replace('/Bearer\s+[A-Za-z0-9._\-]+/i', 'Bearer ***', $message) ?? $message;

        return $message;
    }

    public static function workType(string $location, string $text, ?bool $remoteFlag = null): string
    {
        if ($remoteFlag === true) {
            return 'remote';
        }

        $hay = mb_strtolower($location.' '.$text);
        if (str_contains($hay, 'hybrid')) {
            return 'hybrid';
        }
        if (str_contains($hay, 'remote') || str_contains($hay, 'work from home')) {
            return 'remote';
        }
        if (str_contains($hay, 'on-site') || str_contains($hay, 'onsite') || str_contains($hay, 'on site')) {
            return 'onsite';
        }

        return 'unknown';
    }
}
