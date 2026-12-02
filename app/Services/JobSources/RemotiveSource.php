<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;

class RemotiveSource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'remotive';
    }

    public function fetch(string $query): array
    {
        $payload = $this->getJson((string) config('jobpilot.sources.remotive.endpoint'), [
            'search' => $query === '*' ? 'developer' : $query,
        ]);

        $jobs = [];
        foreach ($payload['jobs'] ?? [] as $item) {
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
        $title = trim((string) ($item['title'] ?? ''));
        $link = trim((string) ($item['url'] ?? ''));
        if ($title === '' || $link === '') {
            return null;
        }

        $location = trim((string) ($item['candidate_required_location'] ?? 'Remote'));
        $description = Text::plain((string) ($item['description'] ?? ''), (int) config('jobpilot.description_limit', 3000));

        return new JobData(
            title: $title,
            company: trim((string) ($item['company_name'] ?? 'Unknown')) ?: 'Unknown',
            location: $location !== '' ? $location : 'Remote',
            workType: Text::workType($location, $description, true),
            description: $description,
            jobLink: $link,
            applyEmail: EmailExtractor::extract($description),
            source: $this->name(),
            postedAt: $this->postedAt($item['publication_date'] ?? null),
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
