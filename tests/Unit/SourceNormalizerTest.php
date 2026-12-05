<?php

namespace Tests\Unit;

use App\Services\JobSources\AdzunaSource;
use App\Services\JobSources\IndeedSource;
use App\Services\JobSources\JSearchSource;
use App\Services\JobSources\LinkedInSource;
use App\Services\JobSources\RemoteOkSource;
use App\Services\JobSources\RemotiveSource;
use App\Services\JobSources\WeWorkRemotelySource;
use Illuminate\Support\Facades\Http;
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

    public function test_indeed_and_linkedin_keep_only_their_listings(): void
    {
        Http::fake([
            '*jsearch.p.rapidapi.com/*' => Http::response([
                'data' => [
                    'jobs' => [
                        $this->publisherJob('Indeed', 'https://www.indeed.com/viewjob?jk=1'),
                        $this->publisherJob('LinkedIn', 'https://www.linkedin.com/jobs/view/2'),
                        $this->publisherJob('Acme Careers', 'https://example.com/jobs/3'),
                    ],
                ],
            ]),
        ]);

        $jsearch = new JSearchSource;
        $indeed = (new IndeedSource($jsearch))->fetch('AI developer Dubai');
        $linkedin = (new LinkedInSource($jsearch))->fetch('AI developer Dubai');

        $this->assertCount(1, $indeed);
        $this->assertSame('indeed', $indeed[0]->source);
        $this->assertStringContainsString('indeed.com', $indeed[0]->jobLink);
        $this->assertCount(1, $linkedin);
        $this->assertSame('linkedin', $linkedin[0]->source);
        $this->assertStringContainsString('linkedin.com', $linkedin[0]->jobLink);
        $this->assertSame('ae', $jsearch->countryFor('AI developer Dubai'));
        Http::assertSent(fn ($request) => ($request['query'] ?? '') === 'AI developer Dubai via indeed' && ($request['country'] ?? '') === 'ae');
        Http::assertSent(fn ($request) => ($request['query'] ?? '') === 'AI developer Dubai via linkedin');
    }

    /**
     * @return array<string, mixed>
     */
    private function publisherJob(string $publisher, string $link): array
    {
        return [
            'job_title' => 'AI Developer',
            'employer_name' => 'Acme',
            'job_city' => 'Dubai',
            'job_country' => 'AE',
            'job_description' => 'Laravel and LangChain.',
            'job_apply_link' => $link,
            'job_publisher' => $publisher,
            'job_posted_at_datetime_utc' => '2026-11-30T12:00:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/'.$name)), true);
    }
}
