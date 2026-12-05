<?php

declare(strict_types=1);

namespace App\Services;

final class PostingAge
{
    public const MAX_WEEKS = 52;

    public const MAX_DAYS = 30;

    public static function totalDays(int $weeks, int $days): int
    {
        $weeks = max(0, min(self::MAX_WEEKS, $weeks));
        $days = max(0, min(self::MAX_DAYS, $days));

        return ($weeks * 7) + $days;
    }
}
