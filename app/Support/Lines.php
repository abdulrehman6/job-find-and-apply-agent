<?php

declare(strict_types=1);

namespace App\Support;

final class Lines
{
    /**
     * @return list<string>
     */
    public static function split(string $value): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }

    /**
     * @param  list<string>  $lines
     */
    public static function join(array $lines): string
    {
        return implode("\n", $lines);
    }

    /**
     * @return list<array{name: string, stack: string, summary: string}>
     */
    public static function projectsFromText(string $value): array
    {
        $blocks = preg_split("/\n\s*\n/", trim($value)) ?: [];
        $projects = [];
        foreach ($blocks as $block) {
            $parts = array_map('trim', explode('|', trim($block), 3));
            if (($parts[0] ?? '') === '') {
                continue;
            }
            $projects[] = [
                'name' => $parts[0],
                'stack' => $parts[1] ?? '',
                'summary' => $parts[2] ?? '',
            ];
        }

        return $projects;
    }

    /**
     * @param  list<array<string, string>>  $projects
     */
    public static function projectsToText(array $projects): string
    {
        return implode("\n\n", array_map(function ($project) {
            return trim(($project['name'] ?? '').' | '.($project['stack'] ?? '').' | '.($project['summary'] ?? ''));
        }, $projects));
    }
}
