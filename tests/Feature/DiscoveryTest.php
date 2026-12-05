<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\AiCall;
use App\Models\JobListing;
use App\Services\SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    public function test_a_failing_source_does_not_stop_the_run_and_duplicates_are_skipped(): void
    {
        $settings = app(SettingsStore::class);
        $settings->set('queries', ['AI developer Dubai']);
        $settings->set('sources', [
            'jsearch' => true,
            'remotive' => true,
            'remoteok' => false,
            'wwr' => false,
            'adzuna' => false,
            'indeed' => false,
            'linkedin' => false,
        ]);

        Http::fake([
            '*jsearch.p.rapidapi.com/*' => Http::response([
                'data' => [[
                    'job_title' => 'AI Developer',
                    'employer_name' => 'Acme',
                    'job_city' => 'Dubai',
                    'job_country' => 'AE',
                    'job_description' => 'Laravel and LangChain product work.',
                    'job_apply_link' => 'https://example.com/jobs/ai-1',
                    'job_is_remote' => false,
                    'job_posted_at_datetime_utc' => now()->subHour()->toIso8601String(),
                ]],
            ]),
            '*remotive.com/*' => Http::response(['error' => 'down'], 500),
            '*generativelanguage.googleapis.com/*' => Http::response($this->gemini([
                'score' => 86,
                'fit' => true,
                'matched_skills' => ['Laravel', 'LangChain'],
                'missing_skills' => [],
                'why' => 'The role matches Laravel and LangChain.',
                'cover_letter' => 'I built an AI support agent with LangChain.',
                'apply_method' => 'external_form',
                'deal_breakers' => [],
            ])),
        ]);

        $this->artisan('jobpilot:run', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(1, JobListing::query()->where('status', JobStatus::PendingApproval)->count());
        $run = \App\Models\RunLog::query()->first();
        $this->assertNotEmpty($run->stats['failed_sources']);

        $this->artisan('jobpilot:run', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(1, JobListing::query()->where('job_link', 'https://example.com/jobs/ai-1')->count());
    }

    public function test_deal_breakers_and_irrelevant_jobs_skip_the_model(): void
    {
        $settings = app(SettingsStore::class);
        $settings->set('queries', ['AI developer Dubai']);
        $settings->set('sources', [
            'jsearch' => true, 'remotive' => false, 'remoteok' => false, 'wwr' => false, 'adzuna' => false, 'indeed' => false, 'linkedin' => false,
        ]);

        Http::fake([
            '*jsearch.p.rapidapi.com/*' => Http::response([
                'data' => [
                    [
                        'job_title' => 'AI Developer',
                        'employer_name' => 'Bad Co',
                        'job_city' => 'Dubai',
                        'job_country' => 'AE',
                        'job_description' => 'Laravel role that is commission-only.',
                        'job_apply_link' => 'https://example.com/jobs/bad',
                        'job_posted_at_datetime_utc' => now()->subHour()->toIso8601String(),
                    ],
                    [
                        'job_title' => 'Pastry chef',
                        'employer_name' => 'Bakery',
                        'job_city' => 'Dubai',
                        'job_country' => 'AE',
                        'job_description' => 'Bake bread for a hotel kitchen.',
                        'job_apply_link' => 'https://example.com/jobs/bread',
                        'job_posted_at_datetime_utc' => now()->subHour()->toIso8601String(),
                    ],
                ],
            ]),
        ]);

        $this->artisan('jobpilot:run', ['--dry-run' => true, '--source' => 'jsearch'])->assertSuccessful();

        $this->assertSame(0, AiCall::query()->count());
        $this->assertDatabaseHas('job_listings', ['job_link' => 'https://example.com/jobs/bad', 'skip_reason' => 'deal_breaker']);
        $this->assertDatabaseHas('job_listings', ['job_link' => 'https://example.com/jobs/bread', 'skip_reason' => 'irrelevant']);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis'));
    }

    public function test_jobs_older_than_the_configured_week_are_skipped(): void
    {
        $settings = app(SettingsStore::class);
        $settings->set('queries', ['AI developer Dubai']);
        $settings->set('max_posting_age_weeks', 1);
        $settings->set('max_posting_age_days', 2);
        $settings->set('sources', [
            'jsearch' => true, 'remotive' => false, 'remoteok' => false, 'wwr' => false, 'adzuna' => false, 'indeed' => false, 'linkedin' => false,
        ]);

        Http::fake([
            '*jsearch.p.rapidapi.com/*' => Http::response([
                'data' => [
                    [
                        'job_title' => 'AI Developer',
                        'employer_name' => 'Fresh Co',
                        'job_city' => 'Dubai',
                        'job_country' => 'AE',
                        'job_description' => 'Laravel and LangChain product work.',
                        'job_apply_link' => 'https://example.com/jobs/fresh',
                        'job_posted_at_datetime_utc' => now()->subDays(8)->toIso8601String(),
                    ],
                    [
                        'job_title' => 'AI Developer',
                        'employer_name' => 'Old Co',
                        'job_city' => 'Dubai',
                        'job_country' => 'AE',
                        'job_description' => 'Laravel and LangChain product work.',
                        'job_apply_link' => 'https://example.com/jobs/old',
                        'job_posted_at_datetime_utc' => now()->subDays(10)->toIso8601String(),
                    ],
                ],
            ]),
            '*generativelanguage.googleapis.com/*' => Http::response($this->gemini([
                'score' => 86,
                'fit' => true,
                'matched_skills' => ['Laravel', 'LangChain'],
                'missing_skills' => [],
                'why' => 'The role matches Laravel and LangChain.',
                'cover_letter' => 'I built an AI support agent with LangChain.',
                'apply_method' => 'external_form',
                'deal_breakers' => [],
            ])),
        ]);

        $this->artisan('jobpilot:run', ['--dry-run' => true, '--source' => 'jsearch'])->assertSuccessful();

        $this->assertDatabaseHas('job_listings', ['job_link' => 'https://example.com/jobs/old', 'skip_reason' => 'stale']);
        $this->assertDatabaseHas('job_listings', ['job_link' => 'https://example.com/jobs/fresh', 'status' => JobStatus::PendingApproval->value]);
    }

    public function test_posting_age_accepts_weeks_and_days(): void
    {
        $user = \App\Models\User::factory()->create();
        $payload = [
            'min_score' => 70,
            'run_time' => '08:00',
            'timezone' => 'Asia/Karachi',
            'notify_email' => 'admin@example.com',
            'queries' => "AI developer Dubai",
        ];

        $this->actingAs($user)->put(route('settings.update'), $payload + [
            'max_posting_age_weeks' => 0,
            'max_posting_age_days' => 0,
        ])->assertSessionHasErrors('max_posting_age_days');

        $this->actingAs($user)->put(route('settings.update'), $payload + [
            'max_posting_age_weeks' => 2,
            'max_posting_age_days' => 3,
        ])->assertSessionHasNoErrors();

        $settings = app(SettingsStore::class);
        $this->assertSame(2, $settings->int('max_posting_age_weeks'));
        $this->assertSame(3, $settings->int('max_posting_age_days'));
    }

    public function test_malformed_model_output_is_retried_and_then_skipped(): void
    {
        $settings = app(SettingsStore::class);
        $settings->set('queries', ['AI developer Dubai']);
        $settings->set('sources', [
            'jsearch' => true, 'remotive' => false, 'remoteok' => false, 'wwr' => false, 'adzuna' => false, 'indeed' => false, 'linkedin' => false,
        ]);

        Http::fake([
            '*jsearch.p.rapidapi.com/*' => Http::response([
                'data' => [[
                    'job_title' => 'AI Developer',
                    'employer_name' => 'Acme',
                    'job_city' => 'Dubai',
                    'job_country' => 'AE',
                    'job_description' => 'Laravel services for customers.',
                    'job_apply_link' => 'https://example.com/jobs/malformed',
                    'job_posted_at_datetime_utc' => now()->subHour()->toIso8601String(),
                ]],
            ]),
            '*generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'hello']]]]],
            ]),
            '*api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'still not json']]],
            ]),
        ]);

        $this->artisan('jobpilot:run', ['--source' => 'jsearch'])->assertSuccessful();

        $this->assertDatabaseHas('job_listings', ['job_link' => 'https://example.com/jobs/malformed', 'skip_reason' => 'ai_failed']);
        $this->assertGreaterThanOrEqual(2, AiCall::query()->where('status', 'failed')->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function gemini(array $payload): array
    {
        return [
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode($payload)]]],
            ]],
            'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 40],
        ];
    }
}
