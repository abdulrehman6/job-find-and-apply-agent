<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\MatchResult;
use App\Models\AiCall;
use App\Models\JobListing;
use App\Models\Profile;
use App\Support\Text;
use Throwable;

class AiManager
{
    public function __construct(
        private readonly GeminiClient $gemini,
        private readonly GroqClient $groq,
        private readonly MatchResponseParser $parser,
        private readonly JobMatchPrompt $prompt,
    ) {}

    public function match(Profile $profile, JobListing $listing): ?MatchResult
    {
        $prompt = $this->prompt->render($profile, $listing);
        $repair = $prompt."\n\nThe previous reply was not valid JSON. Return only the JSON object.";

        foreach ($this->ordered() as $client) {
            $result = $this->attempt($client, $prompt, $listing);
            if ($result instanceof MatchResult) {
                return $result;
            }
            $retry = $this->attempt($client, $repair, $listing);
            if ($retry instanceof MatchResult) {
                return $retry;
            }
        }

        return null;
    }

    /**
     * @return array{provider: string, ok: bool, text: string}
     */
    public function ping(): array
    {
        $client = $this->ordered()[0];
        $response = $client->complete('Return a JSON object {"ok": true} and nothing else.');
        $decoded = json_decode($response['text'], true);

        return [
            'provider' => $client->name(),
            'ok' => is_array($decoded) && (($decoded['ok'] ?? false) === true),
            'text' => $response['text'],
        ];
    }

    /**
     * @return list<LlmClient>
     */
    private function ordered(): array
    {
        $primary = strtolower((string) config('jobpilot.ai_provider', 'gemini'));

        return $primary === 'groq'
            ? [$this->groq, $this->gemini]
            : [$this->gemini, $this->groq];
    }

    private function attempt(LlmClient $client, string $prompt, JobListing $listing): ?MatchResult
    {
        try {
            $response = $client->complete($prompt);
        } catch (Throwable $exception) {
            $this->record($client, $listing, 0, 0, 0, 'failed', Text::redact($exception->getMessage()));

            return null;
        }

        $parsed = $this->parser->parse($response['text']);
        $this->record(
            $client,
            $listing,
            $response['tokens_in'],
            $response['tokens_out'],
            $response['latency_ms'],
            $parsed ? 'success' : 'failed',
            $parsed ? null : 'Response was not valid match JSON.',
        );

        return $parsed;
    }

    private function record(LlmClient $client, JobListing $listing, int $tokensIn, int $tokensOut, int $latency, string $status, ?string $error): void
    {
        $rates = config('jobpilot.rates.'.$client->name(), ['input' => 0, 'output' => 0]);
        $cost = ($tokensIn / 1_000_000) * (float) $rates['input']
            + ($tokensOut / 1_000_000) * (float) $rates['output'];

        AiCall::query()->create([
            'job_listing_id' => $listing->id,
            'provider' => $client->name(),
            'model' => $client->model(),
            'prompt_version' => (string) config('jobpilot.prompt_version'),
            'tokens_in' => $tokensIn,
            'tokens_out' => $tokensOut,
            'latency_ms' => $latency,
            'cost_estimate' => round($cost, 6),
            'status' => $status,
            'error' => $error,
        ]);
    }
}
