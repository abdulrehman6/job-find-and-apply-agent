<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadCvRequest;
use App\Models\Profile;
use App\Services\SettingsStore;
use App\Support\Lines;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $profile = $this->profile();

        return view('profile.edit', ['profile' => $profile]);
    }

    public function update(UpdateProfileRequest $request, SettingsStore $settings): RedirectResponse
    {
        $data = $request->safe()->except(['skills', 'target_titles', 'target_locations', 'projects', 'deal_breakers']);
        $data['skills'] = Lines::split($request->validated('skills'));
        $data['target_titles'] = Lines::split($request->validated('target_titles'));
        $data['target_locations'] = Lines::split($request->validated('target_locations'));
        $data['deal_breakers'] = Lines::split((string) $request->validated('deal_breakers', ''));
        $data['projects'] = Lines::projectsFromText((string) $request->validated('projects', ''));

        $profile = $this->profile();
        $profile->fill($data);
        $profile->user_id = $request->user()->id;
        $profile->save();
        $settings->set('min_score', (int) $profile->min_match_score);

        return back()->with('status', 'Profile saved.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return back()->with('status', 'Password changed.');
    }

    public function uploadCv(UploadCvRequest $request): RedirectResponse
    {
        $profile = $this->profile();
        if ($profile->cv_path) {
            Storage::disk('private')->delete($profile->cv_path);
        }

        $file = $request->file('cv');
        $path = $file->store('cvs', 'private');
        $profile->update([
            'cv_path' => $path,
            'cv_original_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('status', 'CV uploaded.');
    }

    public function downloadCv(): StreamedResponse
    {
        $profile = $this->profile();
        abort_unless($profile->cv_path && Storage::disk('private')->exists($profile->cv_path), 404);

        return Storage::disk('private')->download($profile->cv_path, $profile->cv_original_name ?: 'cv.pdf');
    }

    private function profile(): Profile
    {
        return Profile::query()->firstOrCreate(
            ['user_id' => auth()->id()],
            [
                'full_name' => auth()->user()->name,
                'headline' => 'AI Developer',
                'location' => 'Lahore, Pakistan',
                'years_experience' => 2,
                'skills' => [],
                'target_titles' => [],
                'target_locations' => [],
                'projects' => [],
                'min_match_score' => 70,
                'deal_breakers' => [],
            ],
        );
    }
}
