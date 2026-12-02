<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Http\Requests\DecideApprovalRequest;
use App\Models\Approval;
use App\Models\JobListing;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(): View
    {
        $jobs = JobListing::query()
            ->with('score')
            ->where('status', JobStatus::PendingApproval)
            ->latest('id')
            ->paginate(20);

        return view('approvals.index', compact('jobs'));
    }

    public function confirm(Request $request, Approval $approval, ApprovalService $approvals): View
    {
        $token = (string) $request->query('token', '');
        if ($token === '' || ! hash_equals($approval->token, $token)) {
            abort(403);
        }

        $approval->load('listing.score');
        if ($approval->used_at !== null) {
            return view('approvals.closed', ['message' => 'This link was already used.']);
        }
        if ($approval->expires_at->isPast()) {
            return view('approvals.closed', ['message' => 'This link has expired.']);
        }

        $action = (string) $request->query('action');
        if (! in_array($action, ['approve', 'decline'], true)) {
            abort(404);
        }

        return view('approvals.confirm', [
            'approval' => $approval,
            'action' => $action,
            'token' => $token,
            'postUrl' => $approvals->signedUrl('approvals.decide', $approval),
        ]);
    }

    public function decide(DecideApprovalRequest $request, Approval $approval, ApprovalService $approvals): View
    {
        $approvals->decide($approval, $request->validated('token'), $request->validated('decision'));
        $approval->refresh()->load('listing');

        return view('approvals.closed', [
            'message' => $approval->decision === 'approve'
                ? 'Approved. JobPilot will only email an employer when dry-run is off and the job has an application email.'
                : 'Declined. JobPilot will not apply.',
        ]);
    }
}
