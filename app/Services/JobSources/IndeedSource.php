<?php

declare(strict_types=1);

namespace App\Services\JobSources;

class IndeedSource extends PublisherSearchSource
{
    public function name(): string
    {
        return 'indeed';
    }

    protected function publisher(): string
    {
        return 'indeed';
    }
}
