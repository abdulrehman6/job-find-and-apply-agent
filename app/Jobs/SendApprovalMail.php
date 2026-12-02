<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Approval;
use App\Models\JobListing;
use App\Services\ApprovalService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendApprovalMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $listingId, public int $approvalId) {}

    public function handle(ApprovalService $approvals): void
    {
        $listing = JobListing::query()->with('score')->find($this->listingId);
        $approval = Approval::query()->find($this->approvalId);
        if ($listing && $approval) {
            $approvals->sendMail($listing, $approval);
        }
    }
}
