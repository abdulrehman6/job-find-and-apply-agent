<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use App\Data\JobData;

interface JobSourceInterface
{
    public function name(): string;

    /**
     * @return list<JobData>
     */
    public function fetch(string $query): array;
}
