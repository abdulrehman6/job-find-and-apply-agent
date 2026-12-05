<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;

abstract class PublisherSearchSource implements JobSourceInterface
{
    public function __construct(protected readonly JSearchSource $jsearch) {}

    abstract protected function publisher(): string;

    public function fetch(string $query): array
    {
        $jobs = [];
        $search = trim($query.' via '.$this->publisher());
        foreach ($this->jsearch->search($search, $this->jsearch->datePosted(), $this->jsearch->countryFor($query), 2) as $item) {
            $job = $this->jsearch->normalize($item);
            if ($job === null || ! $this->matches($item, $job)) {
                continue;
            }
            $jobs[] = $job->withSource($this->name());
        }

        return $jobs;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function matches(array $item, JobData $job): bool
    {
        $needle = $this->publisher();
        $publisher = strtolower((string) ($item['job_publisher'] ?? ''));
        if (str_contains($publisher, $needle)) {
            return true;
        }

        $host = strtolower((string) parse_url($job->jobLink, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        return $host === $needle.'.com' || str_ends_with($host, '.'.$needle.'.com');
    }
}
