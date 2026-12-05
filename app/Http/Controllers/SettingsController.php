<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Profile;
use App\Services\SettingsStore;
use App\Support\Lines;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(SettingsStore $settings): View
    {
        return view('settings.edit', [
            'settings' => [
                'min_score' => $settings->int('min_score', 70),
                'max_posting_age_weeks' => $settings->int('max_posting_age_weeks', 0),
                'max_posting_age_days' => $settings->int('max_posting_age_days', 7),
                'dry_run' => $settings->bool('dry_run', true),
                'run_time' => (string) $settings->get('run_time', '08:00'),
                'timezone' => (string) $settings->get('timezone', 'Asia/Karachi'),
                'notify_email' => (string) $settings->get('notify_email', ''),
                'queries' => Lines::join($settings->stringList('queries')),
                'sources' => $settings->get('sources', []),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingsStore $settings): RedirectResponse
    {
        $settings->set('min_score', (int) $request->validated('min_score'));
        $settings->set('max_posting_age_weeks', (int) $request->validated('max_posting_age_weeks'));
        $settings->set('max_posting_age_days', (int) $request->validated('max_posting_age_days'));
        $settings->set('dry_run', $request->boolean('dry_run'));
        $settings->set('run_time', $request->validated('run_time'));
        $settings->set('timezone', $request->validated('timezone'));
        $settings->set('notify_email', $request->validated('notify_email'));
        $settings->set('queries', Lines::split($request->validated('queries')));
        $settings->set('sources', [
            'jsearch' => $request->boolean('sources.jsearch'),
            'remotive' => $request->boolean('sources.remotive'),
            'remoteok' => $request->boolean('sources.remoteok'),
            'wwr' => $request->boolean('sources.wwr'),
            'adzuna' => $request->boolean('sources.adzuna'),
            'indeed' => $request->boolean('sources.indeed'),
            'linkedin' => $request->boolean('sources.linkedin'),
        ]);

        Profile::query()->first()?->update(['min_match_score' => (int) $request->validated('min_score')]);

        return back()->with('status', 'Settings saved.');
    }
}
