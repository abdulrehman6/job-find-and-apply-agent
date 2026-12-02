<?php

declare(strict_types=1);

namespace App\Services;

class ScoreGate
{
    public function passes(bool $fit, int $score, int $minScore): bool
    {
        return $fit && $score >= $minScore;
    }
}
