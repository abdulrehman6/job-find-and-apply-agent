<?php

declare(strict_types=1);

namespace App\Services\Ai;

interface LlmClient
{
    public function name(): string;

    public function model(): string;

    /**
     * @return array{text: string, tokens_in: int, tokens_out: int, latency_ms: int}
     */
    public function complete(string $prompt): array;
}
