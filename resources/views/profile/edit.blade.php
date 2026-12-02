@extends('layouts.app')
@php
    use App\Support\Lines;
@endphp
@section('content')
    <h1>Profile</h1>
    <form method="POST" action="{{ route('profile.update') }}" class="card">
        @csrf
        @method('PUT')
        <label>Name<input name="full_name" value="{{ old('full_name', $profile->full_name) }}" required></label>
        <label>Headline<input name="headline" value="{{ old('headline', $profile->headline) }}" required></label>
        <label>Location<input name="location" value="{{ old('location', $profile->location) }}" required></label>
        <label>Years of experience<input type="number" name="years_experience" value="{{ old('years_experience', $profile->years_experience) }}" required></label>
        <label>Skills, one per line<textarea name="skills" rows="8">{{ old('skills', Lines::join($profile->skills ?? [])) }}</textarea></label>
        <label>Target titles, one per line<textarea name="target_titles" rows="6">{{ old('target_titles', Lines::join($profile->target_titles ?? [])) }}</textarea></label>
        <label>Target locations, one per line<textarea name="target_locations" rows="4">{{ old('target_locations', Lines::join($profile->target_locations ?? [])) }}</textarea></label>
        <label>Projects, one per block: Name | stack | summary<textarea name="projects" rows="8">{{ old('projects', Lines::projectsToText($profile->projects ?? [])) }}</textarea></label>
        <label>Deal-breakers, one per line<textarea name="deal_breakers" rows="5">{{ old('deal_breakers', Lines::join($profile->deal_breakers ?? [])) }}</textarea></label>
        <label>Minimum match score<input type="number" name="min_match_score" min="0" max="100" value="{{ old('min_match_score', $profile->min_match_score) }}"></label>
        <button type="submit">Save profile</button>
    </form>
    <form method="POST" action="{{ route('cv.store') }}" enctype="multipart/form-data" class="card">
        @csrf
        <h2>CV</h2>
        <p>{{ $profile->cv_original_name ? 'Current file: '.$profile->cv_original_name : 'No CV uploaded yet.' }}</p>
        @if ($profile->cv_path)
            <p><a href="{{ route('cv.download') }}">Download CV</a></p>
        @endif
        <label>PDF, 2 MB maximum<input type="file" name="cv" accept="application/pdf" required></label>
        <button type="submit">Upload CV</button>
    </form>
    <form method="POST" action="{{ route('password.update') }}" class="card">
        @csrf
        @method('PUT')
        <h2>Password</h2>
        <label>Current password<input type="password" name="current_password" required></label>
        <label>New password<input type="password" name="password" required></label>
        <label>Confirm new password<input type="password" name="password_confirmation" required></label>
        <button type="submit">Change password</button>
    </form>
@endsection
