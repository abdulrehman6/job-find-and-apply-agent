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
}
