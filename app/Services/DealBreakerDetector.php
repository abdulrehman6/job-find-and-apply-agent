<?php

declare(strict_types=1);

namespace App\Services;

class DealBreakerDetector
{
    /**
     * Deterministic deal-breaker check. The LLM is also instructed to reject
     * these cases. A hit here skips the model so a bad posting never spends a token.
     *
     * @return list<string>
     */
    public function detect(string $title, string $description): array
    {
        $hay = mb_strtolower($title."\n".$description);
        $hits = [];

        $rules = [
            'unpaid_or_commission' => [
                'unpaid',
                'commission only',
                'commission-only',
                'commission-based only',
                'volunteer role',
                'no salary',
            ],
            'residency_restricted_remote' => [
                'us residents only',
                'u.s. residents only',
                'must be based in the us',
                'must be based in the u.s',
                'must reside in the united states',
                'must be located in the united states',
                'us citizens only',
                'only candidates in the us',
                'eu residents only',
                'must be based in the eu',
                'must reside in the european union',
                'european union residents only',
                'must be located in europe',
                'uk residents only',
                'must be authorised to work in the united states',
                'must be authorized to work in the united states',
            ],
            'mandatory_arabic' => [
                'mandatory arabic',
                'native arabic',
                'arabic is required',
                'arabic required',
                'must speak arabic',
                'fluent arabic required',
                'arabic speaker required',
            ],
            'seniority_6_plus' => [
                '6+ years',
                '6 + years',
                '7+ years',
                '8+ years',
                '9+ years',
                '10+ years',
                'minimum of 6 years',
                'minimum 6 years',
                'at least 6 years',
                'at least six years',
                'six or more years',
                '6 or more years',
            ],
            'non_technical' => [
                'cold calling',
                'appointment setter',
                'commission-only sales',
                'no coding required',
                'non-technical role',
                'data entry clerk',
                'telemarketing',
            ],
            'suspicious' => [
                'processing fee',
                'pay a fee to apply',
                'wire transfer',
                'send us money',
                'registration fee',
                'whatsapp only',
                'telegram only',
                'crypto investment required',
            ],
        ];

        foreach ($rules as $key => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($hay, $needle)) {
                    $hits[] = $key;
                    break;
                }
            }
        }

        return $hits;
    }
}
