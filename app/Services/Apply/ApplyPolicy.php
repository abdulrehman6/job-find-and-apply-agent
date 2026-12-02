<?php

declare(strict_types=1);

namespace App\Services\Apply;

final class ApplyPolicy
{
    public const RULE = 'Never automate LinkedIn, Indeed, or any external form submission. Email the employer, or hand the link back to the user.';

    /** @var list<string> */
    public const BLOCKED_HOSTS = [
        'linkedin.com',
        'indeed.com',
        'glassdoor.com',
    ];

    public static function forbidsAutomatedForm(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        foreach (self::BLOCKED_HOSTS as $blocked) {
            if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                return true;
            }
        }

        return false;
    }
}
