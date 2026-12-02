<?php

declare(strict_types=1);

namespace App\Data;

final class MatchResult
{
    /**
     * @param  list<string>  $matchedSkills
     * @param  list<string>  $missingSkills
     * @param  list<string>  $dealBreakers
     */
    public function __construct(
        public readonly int $score,
        public readonly bool $fit,
        public readonly array $matchedSkills,
        public readonly array $missingSkills,
        public readonly string $why,
        public readonly string $coverLetter,
        public readonly string $applyMethod,
        public readonly array $dealBreakers,
    ) {}
}
