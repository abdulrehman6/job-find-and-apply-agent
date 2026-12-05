<?php

declare(strict_types=1);

namespace App\Services\JobSources;

use InvalidArgumentException;

class SourceRegistry
{
    public function __construct(
        private readonly JSearchSource $jsearch,
        private readonly RemotiveSource $remotive,
        private readonly RemoteOkSource $remoteOk,
        private readonly WeWorkRemotelySource $weWorkRemotely,
        private readonly AdzunaSource $adzuna,
        private readonly IndeedSource $indeed,
        private readonly LinkedInSource $linkedin,
    ) {}

    /**
     * @return array<string, JobSourceInterface>
     */
    public function all(): array
    {
        return [
            $this->jsearch->name() => $this->jsearch,
            $this->remotive->name() => $this->remotive,
            $this->remoteOk->name() => $this->remoteOk,
            $this->weWorkRemotely->name() => $this->weWorkRemotely,
            $this->adzuna->name() => $this->adzuna,
            $this->indeed->name() => $this->indeed,
            $this->linkedin->name() => $this->linkedin,
        ];
    }

    public function get(string $name): JobSourceInterface
    {
        return $this->all()[$name] ?? throw new InvalidArgumentException('Unknown job source ['.$name.'].');
    }
}
