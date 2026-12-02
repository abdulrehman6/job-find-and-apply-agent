<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Profile;

class RelevanceFilter
{
    public function relevant(Profile $profile, string $title, string $description): bool
    {
        $hay = mb_strtolower($title."\n".$description);

        foreach ($this->needles($profile) as $needle) {
            if (str_contains($hay, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function needles(Profile $profile): array
    {
        $raw = array_merge($profile->skills ?? [], $profile->target_titles ?? []);
        $needles = [];

        foreach ($raw as $item) {
            $item = mb_strtolower(trim((string) $item));
            if (mb_strlen($item) >= 3) {
                $needles[] = $item;
            }
            $parts = preg_split('/[^a-z0-9+#.\-]+/i', $item) ?: [];
            foreach ($parts as $part) {
                $part = trim($part);
                if (mb_strlen($part) >= 3) {
                    $needles[] = $part;
                }
            }
        }

        return array_values(array_unique($needles));
    }
}
