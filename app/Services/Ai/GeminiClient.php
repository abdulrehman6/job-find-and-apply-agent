<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient implements LlmClient
{
    public function name(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return (string) config('jobpilot.gemini.model');
    }

    public function complete(string $prompt): array
    {
        $key = (string) config('jobpilot.gemini.key');
        if ($key === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $url = rtrim((string) config('jobpilot.gemini.endpoint'), '/').'/'.$this->model().':generateContent';
        $started = hrtime(true);
        $response = Http::withHeaders(['x-goog-api-key' => $key])
            ->timeout((int) config('jobpilot.http_timeout', 20))
            ->retry(2, 300, fn ($exception) => $exception instanceof ConnectionException)
            ->post($url, [
                'generationConfig' => [
                    'temperature' => (float) config('jobpilot.temperature', 0.2),
                    'responseMimeType' => 'application/json',
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $prompt]]],
                ],
            ]);
        $latency = (int) ((hrtime(true) - $started) / 1_000_000);

        if ($response->failed()) {
            throw new RuntimeException('Gemini HTTP '.$response->status());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || $text === '') {
            throw new RuntimeException('Gemini returned no text.');
        }

        return [
            'text' => $text,
            'tokens_in' => (int) data_get($response->json(), 'usageMetadata.promptTokenCount', 0),
            'tokens_out' => (int) data_get($response->json(), 'usageMetadata.candidatesTokenCount', 0),
            'latency_ms' => $latency,
        ];
    }
}
