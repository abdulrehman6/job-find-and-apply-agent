<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Services\PostingAge;
use App\Services\SettingsStore;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class JSearchSource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'jsearch';
    }

    public function fetch(string $query): array
    {
        $jobs = [];
        foreach ($this->search($query, $this->datePosted(), $this->countryFor($query)) as $item) {
            $normalized = $this->normalize($item);
            if ($normalized !== null) {
                $jobs[] = $normalized;
            }
        }

        return $jobs;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $query, string $datePosted = 'week', ?string $country = null, int $pages = 1): array
    {
        $key = (string) config('jobpilot.sources.jsearch.key');
        $host = (string) config('jobpilot.sources.jsearch.host');
        if ($key === '') {
            throw new \RuntimeException('JSearch API key is not configured.');
        }

        $parameters = [
            'query' => $query,
            'num_pages' => max(1, min(5, $pages)),
            'date_posted' => $datePosted,
        ];
        if ($country !== null && $country !== '') {
            $parameters['country'] = $country;
        }

        $payload = $this->getJson('https://'.$host.'/search-v2', $parameters, [
            'X-RapidAPI-Key' => $key,
            'X-RapidAPI-Host' => $host,
        ]);

        $data = $payload['data'] ?? [];
        $rows = is_array($data) && isset($data['jobs']) && is_array($data['jobs']) ? $data['jobs'] : $data;
        $items = [];
        foreach ($rows as $item) {
            if (is_array($item) && isset($item['job_title'])) {
                $items[] = $item;
            }
        }

        return $items;
    }

    public function datePosted(?SettingsStore $settings = null): string
    {
        if ($settings === null && ! Schema::hasTable('settings')) {
            return 'week';
        }

        $settings ??= app(SettingsStore::class);
        $days = PostingAge::totalDays(
            $settings->int('max_posting_age_weeks', 0),
            $settings->int('max_posting_age_days', 7),
        );

        return match (true) {
            $days <= 1 => 'today',
            $days <= 3 => '3days',
            $days <= 7 => 'week',
            default => 'month',
        };
    }

    public function countryFor(string $query): ?string
    {
        $haystack = strtolower($query);
        $countries = [
            'ae' => ['dubai', 'abu dhabi', 'uae', 'sharjah'],
            'sa' => ['riyadh', 'jeddah', 'saudi', 'dammam'],
            'pk' => ['lahore', 'karachi', 'islamabad', 'pakistan'],
        ];

        foreach ($countries as $code => $words) {
            foreach ($words as $word) {
                if (str_contains($haystack, $word)) {
                    return $code;
                }
            }
        }

        return null;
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
