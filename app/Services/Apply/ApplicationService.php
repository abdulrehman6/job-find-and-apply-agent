<?php

declare(strict_types=1);

namespace App\Services\Apply;

use App\Enums\ApplicationStatus;
use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Mail\EmployerApplicationMail;
use App\Mail\ManualSubmitReadyMail;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\Profile;
use App\Models\User;
use App\Services\SettingsStore;
use App\Support\Text;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ApplicationService
{
    public function __construct(private readonly SettingsStore $settings) {}

    /**
     * Sends an application only after the listing is approved.
     * Never posts to LinkedIn, Indeed, or any external form. See ApplyPolicy::RULE.
     */
    public function apply(JobListing $listing, bool $releaseDryRun = false): JobApplication
    {
        $listing->loadMissing(['score', 'runLog', 'application']);

        if ($listing->status !== JobStatus::Approved) {
            throw new ApplyNotApprovedException('Applications are sent only after approval.');
        }

        if (ApplyPolicy::forbidsAutomatedForm($listing->job_link) && $listing->score?->apply_method !== ApplyMethod::Email) {
            return $this->manual($listing, $this->isDry($listing) && ! $releaseDryRun);
        }

        if ($listing->score?->apply_method === ApplyMethod::Email && $listing->apply_email) {
            return $this->emailEmployer($listing, $this->isDry($listing) && ! $releaseDryRun);
        }

        return $this->manual($listing, $this->isDry($listing) && ! $releaseDryRun);
    }

    public function release(JobListing $listing): JobApplication
    {
        if ($this->settings->bool('dry_run', true)) {
            throw new \RuntimeException('Turn off dry-run in Settings before sending a real application.');
        }

        $listing->update(['status' => JobStatus::Approved]);

        return $this->apply($listing->fresh(['score', 'runLog', 'application']), true);
    }

    public function markApplied(JobListing $listing): void
    {
        if ($listing->status !== JobStatus::ManualSubmitPending) {
            abort(422, 'Only manual submissions can be marked as applied.');
        }

        $listing->update(['status' => JobStatus::Applied]);
        $listing->application?->update(['status' => ApplicationStatus::MarkedApplied]);
    }

    private function emailEmployer(JobListing $listing, bool $dry): JobApplication
    {
        $existing = $listing->application;
        if ($existing && in_array($existing->status, [ApplicationStatus::Sent, ApplicationStatus::MarkedApplied], true)) {
            return $existing;
        }

        $subject = 'Application for '.$listing->title;
        $body = (string) $listing->score?->cover_letter;

        if ($dry) {
            return $this->save($listing, 'email', $listing->apply_email, $subject, $body, ApplicationStatus::DryRun, true, null);
        }

        $profile = Profile::query()->first();
        if (! $profile?->cv_path || ! Storage::disk('private')->exists($profile->cv_path)) {
            return $this->save($listing, 'email', $listing->apply_email, $subject, $body, ApplicationStatus::Failed, false, 'Upload a CV before applying.');
        }

        try {
            Mail::to($listing->apply_email)->send(new EmployerApplicationMail($listing, $profile));
        } catch (Throwable $exception) {
            return $this->save($listing, 'email', $listing->apply_email, $subject, $body, ApplicationStatus::Failed, false, Text::redact($exception->getMessage()));
        }

        $listing->update(['status' => JobStatus::Applied]);

        return $this->save($listing, 'email', $listing->apply_email, $subject, $body, ApplicationStatus::Sent, false, null, now());
    }

    private function manual(JobListing $listing, bool $dry): JobApplication
    {
        $subject = 'Ready to submit: '.$listing->title;
        $body = (string) $listing->score?->cover_letter;

        if ($dry) {
            return $this->save($listing, 'manual', null, $subject, $body, ApplicationStatus::DryRun, true, null);
        }

        try {
            Mail::to($this->recipient())->send(new ManualSubmitReadyMail($listing));
        } catch (Throwable $exception) {
            return $this->save($listing, 'manual', null, $subject, $body, ApplicationStatus::Failed, false, Text::redact($exception->getMessage()));
        }

        $listing->update(['status' => JobStatus::ManualSubmitPending]);

        return $this->save($listing, 'manual', null, $subject, $body, ApplicationStatus::ManualPending, false, null);
    }

    private function save(
        JobListing $listing,
        string $channel,
        ?string $to,
        string $subject,
        string $body,
        ApplicationStatus $status,
        bool $dry,
        ?string $error,
        mixed $sentAt = null,
    ): JobApplication {
        return JobApplication::query()->updateOrCreate(
            ['job_listing_id' => $listing->id],
            [
                'channel' => $channel,
                'to_email' => $to,
                'subject' => $subject,
                'body' => $body,
                'status' => $status,
                'sent_at' => $sentAt,
                'error' => $error,
                'dry_run' => $dry,
            ],
        );
    }

    private function isDry(JobListing $listing): bool
    {
        return $this->settings->bool('dry_run', true) || (bool) $listing->runLog?->dry_run;
    }

    private function recipient(): string
    {
        $configured = $this->settings->get('notify_email');
        if (is_string($configured) && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
            return $configured;
        }

        return (string) User::query()->value('email');
    }
}
