<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobListing;
use App\Services\Apply\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class ApplicationController extends Controller
{
    public function index(): View
    {
        $applications = JobApplication::query()->with('listing')->latest('id')->paginate(20);

        return view('applications.index', compact('applications'));
    }

    public function send(JobListing $jobListing, ApplicationService $applications): RedirectResponse
    {
        try {
            $applications->release($jobListing);
        } catch (Throwable $exception) {
            return back()->withErrors(['send' => $exception->getMessage()]);
        }

        return back()->with('status', 'Application processed.');
    }

    public function markApplied(JobListing $jobListing, ApplicationService $applications): RedirectResponse
    {
        $applications->markApplied($jobListing);

        return back()->with('status', 'Marked as applied.');
    }
}
