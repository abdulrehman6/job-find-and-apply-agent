<?php

namespace Tests\Unit;

use App\Services\JobSources\AdzunaSource;
use App\Services\JobSources\JSearchSource;
use App\Services\JobSources\RemoteOkSource;
use App\Services\JobSources\RemotiveSource;
use App\Services\JobSources\WeWorkRemotelySource;
use Tests\TestCase;

class SourceNormalizerTest extends TestCase
{
    public function test_jsearch_normalizes_a_fixture(): void
    {
        $job = (new JSearchSource)->normalize($this->fixture('jsearch.json'));

        $this->assertNotNull($job);
        $this->assertSame('AI Developer', $job->title);
        $this->assertSame('Acme', $job->company);
        $this->assertSame('Dubai, AE', $job->location);
        $this->assertSame('apply@acme.test', $job->applyEmail);
        $this->assertSame('jsearch', $job->source);
        $this->assertLessThanOrEqual(3000, mb_strlen($job->description));
    }

    public function test_descriptions_are_truncated_to_3000_characters(): void
    {
        $payload = $this->fixture('jsearch.json');
        $payload['job_description'] = str_repeat('Laravel ', 800);
        $job = (new JSearchSource)->normalize($payload);

        $this->assertLessThanOrEqual(3000, mb_strlen($job->description));
        $this->assertGreaterThan(2900, mb_strlen($job->description));
    }

    public function test_other_sources_normalize_fixtures(): void
    {
        $remotive = (new RemotiveSource)->normalize($this->fixture('remotive.json'));
        $remoteOk = (new RemoteOkSource)->normalize($this->fixture('remoteok.json'));
        $adzuna = (new AdzunaSource)->normalize($this->fixture('adzuna.json'));
        $wwr = new WeWorkRemotelySource;
        $item = $wwr->items(file_get_contents(base_path('tests/Fixtures/wwr.xml')))[0];
        $rss = $wwr->normalize($item);

        $this->assertSame('remotive', $remotive->source);
        $this->assertSame('remoteok', $remoteOk->source);
        $this->assertSame('Riyadh Labs', $adzuna->company);
        $this->assertSame('AI Developer', $rss->title);
        $this->assertSame('Acme', $rss->company);
        $this->assertSame('jobs@acme.test', $rss->applyEmail);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/'.$name)), true);
    }
}
