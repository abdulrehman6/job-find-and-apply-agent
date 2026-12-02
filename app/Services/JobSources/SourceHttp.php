<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait SourceHttp
{
    protected function getJson(string $url, array $query = [], array $headers = []): array
    {
        $response = $this->send($url, $query, $headers);
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    protected function getBody(string $url, array $query = [], array $headers = []): string
    {
        return $this->send($url, $query, $headers)->body();
    }

    private function send(string $url, array $query, array $headers): Response
    {
        $response = Http::withHeaders(array_merge([
            'User-Agent' => 'JobPilot/1.0',
            'Accept' => 'application/json',
        ], $headers))
            ->timeout((int) config('jobpilot.http_timeout', 20))
            ->retry(2, 300, function ($exception) {
                return $exception instanceof ConnectionException;
            })
            ->get($url, $query);

        if ($response->failed()) {
            throw new \RuntimeException(static::class.' HTTP '.$response->status());
        }

        return $response;
    }
}
