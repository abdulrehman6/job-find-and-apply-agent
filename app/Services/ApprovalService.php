<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\JobStatus;
use App\Mail\ApprovalRequestMail;
use App\Models\Approval;
use App\Models\JobListing;
use App\Models\User;
use App\Services\Apply\ApplicationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ApprovalService
{
    public function __construct(
        private readonly ApplicationService $applications,
        private readonly SettingsStore $settings,
    ) {}

    public function open(JobListing $listing): Approval
    {
        $existing = $listing->approvals()
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return $listing->approvals()->create([
            'token' => Str::random(48),
            'expires_at' => now()->addHours((int) config('jobpilot.approval_hours', 48)),
        ]);
    }

    public function sendMail(JobListing $listing, Approval $approval): void
    {
        $approval->refresh();
        if ($approval->mailed_at !== null || $approval->used_at !== null) {
            return;
        }

        Mail::to($this->recipient())->send(new ApprovalRequestMail(
            $listing,
            $this->signedUrl('approvals.confirm', $approval, 'approve'),
            $this->signedUrl('approvals.confirm', $approval, 'decline'),
        ));

        $approval->update(['mailed_at' => now()]);
    }

    public function decide(Approval $approval, string $token, string $decision): void
    {
        if (! hash_equals($approval->token, $token)) {
            abort(403);
        }
        if (! in_array($decision, ['approve', 'decline'], true)) {
            abort(422);
        }

        DB::transaction(function () use ($approval, $decision) {
            $locked = Approval::query()->whereKey($approval->id)->lockForUpdate()->firstOrFail();
            if ($locked->used_at !== null) {
                abort(410, 'This link was already used.');
            }
            if ($locked->expires_at->isPast()) {
                abort(410, 'This link has expired.');
            }

            $locked->update([
                'used_at' => now(),
                'decision' => $decision,
            ]);

            $listing = $locked->listing()->lockForUpdate()->firstOrFail();
            if ($decision === 'approve') {
                $listing->update(['status' => JobStatus::Approved]);
                $this->applications->apply($listing->fresh(['score', 'runLog']));

                return;
            }

            $listing->update(['status' => JobStatus::Declined]);
        });
    }

    public function signedUrl(string $name, Approval $approval, ?string $action = null): string
    {
        $parameters = [
            'approval' => $approval->id,
            'token' => $approval->token,
        ];
        if ($action !== null) {
            $parameters['action'] = $action;
        }

        return URL::temporarySignedRoute($name, $approval->expires_at, $parameters);
    }

    public function expireOpen(): int
    {
        $count = 0;
        Approval::query()
            ->whereNull('used_at')
            ->where('expires_at', '<', now())
            ->with('listing')
            ->orderBy('id')
            ->each(function (Approval $approval) use (&$count) {
                $approval->update([
                    'used_at' => now(),
                    'decision' => 'expired',
                ]);
                if ($approval->listing && $approval->listing->status === JobStatus::PendingApproval) {
                    $approval->listing->update(['status' => JobStatus::Expired]);
                }
                $count++;
            });

        return $count;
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
