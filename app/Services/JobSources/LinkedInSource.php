<?php

declare(strict_types=1);

namespace App\Services\JobSources;

class LinkedInSource extends PublisherSearchSource
{
    public function name(): string
    {
        return 'linkedin';
    }

    protected function publisher(): string
    {
        return 'linkedin';
    }
}
