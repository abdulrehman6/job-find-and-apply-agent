<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\JobStatus;
use App\Mail\DailyDigestMail;
use App\Models\JobListing;
use App\Models\RunLog;
use App\Models\User;
use App\Services\SettingsStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class JobPilotDigestCommand extends Command
{
    protected $signature = 'jobpilot:digest';

    protected $description = 'Email the daily digest of discovery results';

    public function handle(SettingsStore $settings): int
    {
        $since = now()->subDay();
        $runs = RunLog::query()->where('created_at', '>=', $since)->get();
        $failedSources = 0;
        foreach ($runs as $run) {
            $failedSources += count($run->stats['failed_sources'] ?? []);
        }

        $stats = [
            'found' => JobListing::query()->where('created_at', '>=', $since)->count(),
            'evaluated' => JobListing::query()->where('created_at', '>=', $since)->whereHas('score')->count(),
            'pending' => JobListing::query()->where('status', JobStatus::PendingApproval)->count(),
            'applied' => JobListing::query()->where('status', JobStatus::Applied)->where('updated_at', '>=', $since)->count(),
            'failed_sources' => $failedSources,
        ];

        $email = $settings->get('notify_email');
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = (string) User::query()->value('email');
        }

        Mail::to($email)->send(new DailyDigestMail($stats));
        $this->info('Digest sent to '.$email.'.');

        return self::SUCCESS;
    }
}
