<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ApprovalService;
use Illuminate\Console\Command;

class JobPilotExpireApprovalsCommand extends Command
{
    protected $signature = 'jobpilot:expire-approvals';

    protected $description = 'Auto-decline approval links that are older than 48 hours';

    public function handle(ApprovalService $approvals): int
    {
        $count = $approvals->expireOpen();
        $this->info('Expired '.$count.' approval '.($count === 1 ? 'link' : 'links').'.');

        return self::SUCCESS;
    }
}
