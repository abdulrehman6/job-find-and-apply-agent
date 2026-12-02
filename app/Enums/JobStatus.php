<?php

declare(strict_types=1);

namespace App\Enums;

enum JobStatus: string
{
    case New = 'new';
    case Skipped = 'skipped';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Declined = 'declined';
    case Applied = 'applied';
    case ManualSubmitPending = 'manual_submit_pending';
    case Expired = 'expired';
}
