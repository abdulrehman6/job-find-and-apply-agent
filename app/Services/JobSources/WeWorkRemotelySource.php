<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;
use App\Support\EmailExtractor;
use App\Support\Text;
use Carbon\Carbon;

class WeWorkRemotelySource implements JobSourceInterface
{
    use SourceHttp;

    public function name(): string
    {
        return 'wwr';
    }

    public function fetch(string $query): array
    {
        $body = $this->getBody((string) config('jobpilot.sources.wwr.endpoint'), [], [
            'Accept' => 'application/rss+xml, application/xml, text/xml',
        ]);

        $jobs = [];
        foreach ($this->items($body) as $item) {
            $normalized = $this->normalize($item);
            if ($normalized === null) {
                continue;
            }
            if ($query !== '*' && ! $this->matches($query, $normalized)) {
                continue;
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
        $rawTitle = trim((string) ($item['title'] ?? ''));
        $link = trim((string) ($item['link'] ?? ''));
        if ($rawTitle === '' || $link === '') {
            return null;
        }

        $company = 'Unknown';
        $title = $rawTitle;
        if (str_contains($rawTitle, ':')) {
            [$company, $title] = array_map('trim', explode(':', $rawTitle, 2));
        }

        $region = trim((string) ($item['region'] ?? ''));
        $description = Text::plain((string) ($item['description'] ?? ''), (int) config('jobpilot.description_limit', 3000));
        $location = $region !== '' ? $region : 'Remote';

        return new JobData(
            title: $title !== '' ? $title : $rawTitle,
            company: $company !== '' ? $company : 'Unknown',
            location: $location,
            workType: 'remote',
            description: $description,
            jobLink: $link,
            applyEmail: EmailExtractor::extract($description),
            source: $this->name(),
            postedAt: $this->postedAt($item['pubDate'] ?? null),
        );
    }

    /**
     * @return list<array<string, string>>
     */
    public function items(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($document === false) {
            throw new \RuntimeException('We Work Remotely RSS could not be parsed.');
        }

        $items = [];
        foreach ($document->channel->item ?? [] as $item) {
            $items[] = [
                'title' => (string) $item->title,
                'link' => (string) $item->link,
                'description' => (string) $item->description,
                'pubDate' => (string) $item->pubDate,
                'region' => (string) ($item->region ?? ''),
            ];
        }

        return $items;
    }

    private function matches(string $query, JobData $job): bool
    {
        $needle = mb_strtolower($query);
        $hay = mb_strtolower($job->title.' '.$job->description.' '.$job->company);

        return str_contains($hay, $needle) || str_contains($hay, strtok($needle, ' ') ?: $needle);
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
