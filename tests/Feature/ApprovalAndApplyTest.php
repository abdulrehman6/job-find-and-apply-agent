<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Mail\EmployerApplicationMail;
use App\Models\JobListing;
use App\Services\Apply\ApplicationService;
use App\Services\Apply\ApplyNotApprovedException;
use App\Services\ApprovalService;
use App\Services\SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ApprovalAndApplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
    }

    public function test_signed_approval_links_are_single_use_and_get_does_not_decide(): void
    {
        $listing = $this->listing(JobStatus::PendingApproval);
        $approval = app(ApprovalService::class)->open($listing);
        $url = app(ApprovalService::class)->signedUrl('approvals.confirm', $approval, 'approve');

        $this->get($url)->assertOk();
        $this->assertNull($approval->fresh()->used_at);
        $this->assertSame(JobStatus::PendingApproval, $listing->fresh()->status);

        $postUrl = app(ApprovalService::class)->signedUrl('approvals.decide', $approval);
        $this->post($postUrl, [
            '_token' => session()->token(),
            'decision' => 'approve',
            'token' => $approval->token,
        ])->assertOk();

        $this->assertNotNull($approval->fresh()->used_at);
        $this->assertSame('approve', $approval->fresh()->decision);
        $this->post($postUrl, [
            '_token' => session()->token(),
            'decision' => 'approve',
            'token' => $approval->token,
        ])->assertStatus(410);
    }

    public function test_expired_signature_is_rejected(): void
    {
        $listing = $this->listing(JobStatus::PendingApproval);
        $approval = app(ApprovalService::class)->open($listing);
        $url = URL::temporarySignedRoute('approvals.confirm', now()->subMinute(), [
            'approval' => $approval->id,
            'token' => $approval->token,
            'action' => 'approve',
        ]);

        $this->get($url)->assertForbidden();
        $this->assertNull($approval->fresh()->decision);
    }

    public function test_nothing_is_sent_without_approval(): void
    {
        $listing = $this->listing(JobStatus::PendingApproval);

        try {
            app(ApplicationService::class)->apply($listing);
            $this->fail('An unapproved job was applied to.');
        } catch (ApplyNotApprovedException) {
            $this->assertDatabaseCount('applications', 0);
        }
    }

    public function test_dry_run_does_not_email_the_employer(): void
    {
        app(SettingsStore::class)->set('dry_run', true);
        $listing = $this->listing(JobStatus::Approved);

        $application = app(ApplicationService::class)->apply($listing);

        $this->assertSame(ApplicationStatus::DryRun, $application->status);
        $this->assertTrue($application->dry_run);
        $this->assertSame(JobStatus::Approved, $listing->fresh()->status);
        Mail::assertNotSent(EmployerApplicationMail::class);
    }

    public function test_external_forms_are_never_submitted(): void
    {
        Http::fake();
        app(SettingsStore::class)->set('dry_run', false);
        $listing = $this->listing(JobStatus::Approved, ApplyMethod::ExternalForm);
        $listing->update(['job_link' => 'https://www.linkedin.com/jobs/view/99', 'apply_email' => null]);

        app(ApplicationService::class)->apply($listing->fresh('score'));

        Http::assertNothingSent();
        $this->assertSame(JobStatus::ManualSubmitPending, $listing->fresh()->status);
    }

    private function listing(JobStatus $status, ApplyMethod $method = ApplyMethod::Email): JobListing
    {
        $listing = JobListing::factory()->create(['status' => $status]);
        $listing->score()->create([
            'score' => 82,
            'fit' => true,
            'matched_skills' => ['Laravel'],
            'missing_skills' => [],
            'why' => 'Good fit.',
            'cover_letter' => 'I would like to join the team.',
            'apply_method' => $method,
            'deal_breakers' => [],
            'prompt_version' => 'job_match_v1',
        ]);

        return $listing->fresh('score');
    }
}
