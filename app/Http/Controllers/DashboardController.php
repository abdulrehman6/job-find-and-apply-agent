<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Models\JobListing;
use App\Models\RunLog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'counts' => [
                'today' => JobListing::query()->whereDate('created_at', today())->count(),
                'pending' => JobListing::query()->where('status', JobStatus::PendingApproval)->count(),
                'applied' => JobListing::query()->where('status', JobStatus::Applied)->count(),
                'manual' => JobListing::query()->where('status', JobStatus::ManualSubmitPending)->count(),
            ],
            'lastRun' => RunLog::query()->latest('id')->first(),
        ]);
    }
}
