<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonInterface;

final class JobData
{
    public function __construct(
        public readonly string $title,
        public readonly string $company,
        public readonly string $location,
        public readonly string $workType,
        public readonly string $description,
        public readonly string $jobLink,
        public readonly ?string $applyEmail,
        public readonly string $source,
        public readonly ?CarbonInterface $postedAt,
    ) {}

    public function withSource(string $source): self
    {
        return new self(
            title: $this->title,
            company: $this->company,
            location: $this->location,
            workType: $this->workType,
            description: $this->description,
            jobLink: $this->jobLink,
            applyEmail: $this->applyEmail,
            source: $source,
            postedAt: $this->postedAt,
        );
    }
}
