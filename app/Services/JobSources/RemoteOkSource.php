<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;

class RemoteOkSource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'remoteok';
    }

    public function fetch(string $query): array
    {
        $payload = $this->getJson((string) config('jobpilot.sources.remoteok.endpoint'));
        $needle = mb_strtolower($query);
        $jobs = [];

        foreach ($payload as $item) {
            if (! is_array($item) || ! isset($item['position'])) {
                continue;
            }
            $normalized = $this->normalize($item);
            if ($normalized === null) {
                continue;
            }
            if ($query !== '*' && $needle !== '' && ! str_contains(mb_strtolower($normalized->title.' '.$normalized->description), $needle)) {
                $tags = mb_strtolower(implode(' ', $item['tags'] ?? []));
                if (! str_contains($tags, $needle) && ! str_contains(mb_strtolower($normalized->title), strtok($needle, ' ') ?: $needle)) {
                    continue;
                }
            }
            $jobs[] = $normalized;
        }

        return $jobs;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function normalize(array $item): ?JobData
    {
        $title = trim((string) ($item['position'] ?? ''));
        $link = trim((string) ($item['url'] ?? $item['apply_url'] ?? ''));
        if ($title === '' || $link === '') {
            return null;
        }

        $location = trim((string) ($item['location'] ?? 'Remote'));
        $description = Text::plain((string) ($item['description'] ?? ''), (int) config('jobpilot.description_limit', 3000));

        return new JobData(
            title: $title,
            company: trim((string) ($item['company'] ?? 'Unknown')) ?: 'Unknown',
            location: $location !== '' ? $location : 'Remote',
            workType: 'remote',
            description: $description,
            jobLink: $link,
            applyEmail: EmailExtractor::extract($description),
            source: $this->name(),
            postedAt: $this->postedAt($item['date'] ?? $item['epoch'] ?? null),
        );
    }

    private function postedAt(mixed $value): ?Carbon
    {
        try {
            if (is_numeric($value)) {
                return Carbon::createFromTimestamp((int) $value);
            }
            if (is_string($value) && $value !== '') {
                return Carbon::parse($value);
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
