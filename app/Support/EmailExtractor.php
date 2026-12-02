<?php

declare(strict_types=1);

namespace App\Support;

final class EmailExtractor
{
    public static function extract(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return null;
        }

        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches);
        $emails = $matches[0] ?? [];
        $preferred = null;

        foreach ($emails as $email) {
            $email = strtolower(trim($email, ".,;:()[]<>\"'"));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (self::ignored($email)) {
                continue;
            }
            $local = strstr($email, '@', true) ?: '';
            if (preg_match('/apply|jobs|job|career|hiring|talent|recruit|hr\b/', $local) === 1) {
                return $email;
            }
            $preferred ??= $email;
        }

        return $preferred;
    }

    private static function ignored(string $email): bool
    {
        $blocked = ['noreply', 'no-reply', 'donotreply', 'do-not-reply'];
        $local = strstr($email, '@', true) ?: '';
        if (in_array($local, $blocked, true)) {
            return true;
        }

        foreach (['example.com', 'example.org', 'sentry.io', 'wixpress.com', 'github.com'] as $domain) {
            if (str_ends_with($email, '@'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
