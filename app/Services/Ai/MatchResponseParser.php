<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\MatchResult;

class MatchResponseParser
{
    public function parse(?string $raw): ?MatchResult
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        if (preg_match('/```(?:json)?\s*(.*?)```/s', $raw, $matches) === 1) {
            $raw = trim($matches[1]);
        }

        $data = json_decode($raw, true);
        if (! is_array($data)) {
            return null;
        }

        foreach (['score', 'fit', 'matched_skills', 'missing_skills', 'why', 'cover_letter', 'apply_method', 'deal_breakers'] as $key) {
            if (! array_key_exists($key, $data)) {
                return null;
            }
        }

        if (! is_numeric($data['score']) || ! is_bool($data['fit'])) {
            return null;
        }
        if (! is_array($data['matched_skills']) || ! is_array($data['missing_skills']) || ! is_array($data['deal_breakers'])) {
            return null;
        }
        if (! is_string($data['why']) || ! is_string($data['cover_letter'])) {
            return null;
        }
        if (! in_array($data['apply_method'], ['email', 'external_form'], true)) {
            return null;
        }

        $dealBreakers = array_values(array_filter(array_map('strval', $data['deal_breakers'])));

        return new MatchResult(
            score: max(0, min(100, (int) $data['score'])),
            fit: $data['fit'] && $dealBreakers === [],
            matchedSkills: array_values(array_map('strval', $data['matched_skills'])),
            missingSkills: array_values(array_map('strval', $data['missing_skills'])),
            why: $data['why'],
            coverLetter: $data['cover_letter'],
            applyMethod: $data['apply_method'],
            dealBreakers: $dealBreakers,
        );
    }
}
