<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;

class JSearchSource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'jsearch';
    }

    public function fetch(string $query): array
    {
        $key = (string) config('jobpilot.sources.jsearch.key');
        $host = (string) config('jobpilot.sources.jsearch.host');
        if ($key === '') {
            throw new \RuntimeException('JSearch API key is not configured.');
        }

        $payload = $this->getJson('https://'.$host.'/search', [
            'query' => $query,
            'page' => 1,
            'num_pages' => 1,
            'date_posted' => '3days',
        ], [
            'X-RapidAPI-Key' => $key,
            'X-RapidAPI-Host' => $host,
        ]);

        $jobs = [];
        foreach ($payload['data'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $normalized = $this->normalize($item);
            if ($normalized !== null) {
                $jobs[] = $normalized;
            }
        }

        return $jobs;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function normalize(array $item): ?JobData
    {
        $title = trim((string) ($item['job_title'] ?? ''));
        $link = trim((string) ($item['job_apply_link'] ?? $item['job_google_link'] ?? ''));
        if ($title === '' || $link === '') {
            return null;
        }

        $city = trim((string) ($item['job_city'] ?? ''));
        $country = trim((string) ($item['job_country'] ?? ''));
        $location = trim($city.($city !== '' && $country !== '' ? ', ' : '').$country);
        $description = Text::plain((string) ($item['job_description'] ?? ''), (int) config('jobpilot.description_limit', 3000));
        $remote = isset($item['job_is_remote']) ? (bool) $item['job_is_remote'] : null;

        return new JobData(
            title: $title,
            company: trim((string) ($item['employer_name'] ?? 'Unknown')) ?: 'Unknown',
            location: $location !== '' ? $location : 'Unknown',
            workType: Text::workType($location, $description, $remote),
            description: $description,
            jobLink: $link,
            applyEmail: EmailExtractor::extract($description),
            source: $this->name(),
            postedAt: $this->postedAt($item['job_posted_at_datetime_utc'] ?? null),
        );
    }

    private function postedAt(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
