<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Http\Requests\UpdateCoverLetterRequest;
use App\Models\JobListing;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobListingController extends Controller
{
    public function index(Request $request): View
    {
        $jobs = JobListing::query()
            ->with('score')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->string('source')))
            ->when($request->filled('location'), fn ($query) => $query->where('location', 'like', '%'.$request->string('location').'%'))
            ->when($request->filled('min_score'), fn ($query) => $query->whereHas('score', fn ($score) => $score->where('score', '>=', (int) $request->input('min_score'))))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'statuses' => JobStatus::cases(),
        ]);
    }

    public function show(JobListing $jobListing): View
    {
        $jobListing->load(['score', 'application', 'approvals', 'runLog']);

        return view('jobs.show', ['job' => $jobListing]);
    }

    public function updateCoverLetter(UpdateCoverLetterRequest $request, JobListing $jobListing): RedirectResponse
    {
        $score = $jobListing->score;
        if ($score === null || in_array($jobListing->status, [JobStatus::Applied, JobStatus::Declined, JobStatus::Expired], true)) {
            return back()->withErrors(['cover_letter' => 'This cover letter can no longer be edited.']);
        }

        $score->update(['cover_letter' => $request->validated('cover_letter')]);

        return back()->with('status', 'Cover letter saved.');
    }

    public function approve(JobListing $jobListing, ApprovalService $approvals): RedirectResponse
    {
        return $this->decide($jobListing, $approvals, 'approve');
    }

    public function decline(JobListing $jobListing, ApprovalService $approvals): RedirectResponse
    {
        return $this->decide($jobListing, $approvals, 'decline');
    }

    private function decide(JobListing $jobListing, ApprovalService $approvals, string $decision): RedirectResponse
    {
        $approval = $jobListing->approvals()->whereNull('used_at')->latest('id')->first();
        if ($approval === null) {
            return back()->withErrors(['decision' => 'There is no open approval for this job.']);
        }

        $approvals->decide($approval, $approval->token, $decision);

        return back()->with('status', $decision === 'approve' ? 'Approved.' : 'Declined.');
    }
}
