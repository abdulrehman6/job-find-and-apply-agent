<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;

class AdzunaSource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'adzuna';
    }

    public function fetch(string $query): array
    {
        $appId = (string) config('jobpilot.sources.adzuna.app_id');
        $appKey = (string) config('jobpilot.sources.adzuna.app_key');
        if ($appId === '' || $appKey === '') {
            throw new \RuntimeException('Adzuna API credentials are not configured.');
        }

        $countries = config('jobpilot.sources.adzuna.countries', ['ae', 'sa']);
        $jobs = [];
        $errors = [];

        foreach ($countries as $country) {
            $country = strtolower((string) $country);
            try {
                $payload = $this->getJson('https://api.adzuna.com/v1/api/jobs/'.$country.'/search/1', [
                    'app_id' => $appId,
                    'app_key' => $appKey,
                    'what' => $query,
                    'results_per_page' => 20,
                    'max_days_old' => 2,
                    'content-type' => 'application/json',
                ]);
            } catch (\Throwable $exception) {
                $errors[] = $country.': '.$exception->getMessage();
                continue;
            }

            foreach ($payload['results'] ?? [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $normalized = $this->normalize($item);
                if ($normalized !== null) {
                    $jobs[] = $normalized;
                }
            }
        }

        if ($jobs === [] && $errors !== []) {
            throw new \RuntimeException('Adzuna failed for every country. '.implode(' | ', $errors));
        }

        return $jobs;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function normalize(array $item): ?JobData
    {
        $title = trim((string) ($item['title'] ?? ''));
        $link = trim((string) ($item['redirect_url'] ?? ''));
        if ($title === '' || $link === '') {
            return null;
        }

        $company = 'Unknown';
        if (isset($item['company']) && is_array($item['company'])) {
            $company = trim((string) ($item['company']['display_name'] ?? 'Unknown')) ?: 'Unknown';
        }
        $location = 'Unknown';
        if (isset($item['location']) && is_array($item['location'])) {
            $location = trim((string) ($item['location']['display_name'] ?? 'Unknown')) ?: 'Unknown';
        }

        $description = Text::plain((string) ($item['description'] ?? ''), (int) config('jobpilot.description_limit', 3000));

        return new JobData(
            title: $title,
            company: $company,
            location: $location,
            workType: Text::workType($location, $description),
            description: $description,
            jobLink: $link,
            applyEmail: EmailExtractor::extract($description),
            source: $this->name(),
            postedAt: $this->postedAt($item['created'] ?? null),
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
