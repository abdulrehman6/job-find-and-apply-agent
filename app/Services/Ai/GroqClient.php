<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqClient implements LlmClient
{
    public function name(): string
    {
        return 'groq';
    }

    public function model(): string
    {
        return (string) config('jobpilot.groq.model');
    }

    public function complete(string $prompt): array
    {
        $key = (string) config('jobpilot.groq.key');
        if ($key === '') {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $started = hrtime(true);
        $response = Http::withToken($key)
            ->timeout((int) config('jobpilot.http_timeout', 20))
            ->retry(2, 300, fn ($exception) => $exception instanceof ConnectionException)
            ->post((string) config('jobpilot.groq.endpoint'), [
                'model' => $this->model(),
                'temperature' => (float) config('jobpilot.temperature', 0.2),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
        $latency = (int) ((hrtime(true) - $started) / 1_000_000);

        if ($response->failed()) {
            throw new RuntimeException('Groq HTTP '.$response->status());
        }

        $text = data_get($response->json(), 'choices.0.message.content');
        if (! is_string($text) || $text === '') {
            throw new RuntimeException('Groq returned no text.');
        }

        return [
            'text' => $text,
            'tokens_in' => (int) data_get($response->json(), 'usage.prompt_tokens', 0),
            'tokens_out' => (int) data_get($response->json(), 'usage.completion_tokens', 0),
            'latency_ms' => $latency,
        ];
    }
}
