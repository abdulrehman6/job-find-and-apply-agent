<?php

declare(strict_types=1);

namespace App\Support;

final class LinkHasher
{
    public static function hash(string $url): string
    {
        return hash('sha256', self::normalize($url));
    }

    public static function normalize(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['host'])) {
            return mb_strtolower($url);
        }

        $host = mb_strtolower($parts['host']);
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = $parts['path'] ?? '';
        $path = rtrim($path, '/');

        $query = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $params);
            foreach ($params as $key => $value) {
                $lower = mb_strtolower((string) $key);
                if (str_starts_with($lower, 'utm_') || in_array($lower, ['fbclid', 'gclid', 'mc_eid'], true)) {
                    continue;
                }
                $query[$key] = $value;
            }
            ksort($query);
        }

        $built = $host.$path;
        if ($query !== []) {
            $built .= '?'.http_build_query($query);
        }

        return $built;
    }
}
