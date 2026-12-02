<?php

declare(strict_types=1);

namespace App\Enums;

enum ApplicationStatus: string
{
    case DryRun = 'dry_run';
    case Sent = 'sent';
    case Failed = 'failed';
    case ManualPending = 'manual_pending';
    case MarkedApplied = 'marked_applied';
}
