<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Jobs\SendApprovalMail;
use App\Models\JobListing;
use App\Models\JobScore;
use App\Models\Profile;
use App\Services\Ai\AiManager;

class JobScoringService
{
    public function __construct(
        private readonly DealBreakerDetector $detector,
        private readonly AiManager $ai,
        private readonly ScoreGate $gate,
        private readonly SettingsStore $settings,
        private readonly ApprovalService $approvals,
    ) {}

    public function score(JobListing $listing): void
    {
        if ($listing->score()->exists()) {
            return;
        }

        $profile = Profile::query()->first();
        if ($profile === null) {
            $listing->update([
                'status' => JobStatus::Skipped,
                'skip_reason' => 'missing_profile',
            ]);

            return;
        }

        $hits = $this->detector->detect($listing->title, $listing->description);
        if ($hits !== []) {
            $this->store($listing, 0, false, [], [], 'Deal-breaker: '.implode(', ', $hits), '', ApplyMethod::ExternalForm, $hits, null, null);
            $listing->update(['status' => JobStatus::Skipped, 'skip_reason' => 'deal_breaker']);

            return;
        }

        $result = $this->ai->match($profile, $listing);
        if ($result === null) {
            $listing->update(['status' => JobStatus::Skipped, 'skip_reason' => 'ai_failed']);

            return;
        }

        $method = $result->applyMethod === 'email' && $listing->apply_email
            ? ApplyMethod::Email
            : ApplyMethod::ExternalForm;

        $this->store(
            $listing,
            $result->score,
            $result->fit,
            $result->matchedSkills,
            $result->missingSkills,
            $result->why,
            $result->coverLetter,
            $method,
            $result->dealBreakers,
            (string) config('jobpilot.ai_provider', 'gemini'),
            null,
        );

        $min = $this->settings->int('min_score', (int) $profile->min_match_score);
        if ($this->gate->passes($result->fit, $result->score, $min)) {
            $listing->update(['status' => JobStatus::PendingApproval, 'skip_reason' => null]);
            $approval = $this->approvals->open($listing);
            SendApprovalMail::dispatch($listing->id, $approval->id);

            return;
        }

        $listing->update([
            'status' => JobStatus::Skipped,
            'skip_reason' => $result->fit ? 'below_min_score' : 'not_a_fit',
        ]);
    }

    /**
     * @param  list<string>  $matched
     * @param  list<string>  $missing
     * @param  list<string>  $dealBreakers
     */
    private function store(
        JobListing $listing,
        int $score,
        bool $fit,
        array $matched,
        array $missing,
        string $why,
        string $coverLetter,
        ApplyMethod $method,
        array $dealBreakers,
        ?string $provider,
        ?string $model,
    ): void {
        JobScore::query()->create([
            'job_listing_id' => $listing->id,
            'score' => $score,
            'fit' => $fit,
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'why' => $why,
            'cover_letter' => $coverLetter,
            'apply_method' => $method,
            'deal_breakers' => $dealBreakers,
            'prompt_version' => (string) config('jobpilot.prompt_version'),
            'provider' => $provider,
            'model' => $model,
        ]);
    }
}
