@extends('layouts.app')
@section('content')
    <h1>Settings</h1>
    <form method="POST" action="{{ route('settings.update') }}" class="card">
        @csrf
        @method('PUT')
        <label>Minimum score<input type="number" name="min_score" min="0" max="100" value="{{ old('min_score', $settings['min_score']) }}"></label>
        <label>Weeks
            <input type="number" name="max_posting_age_weeks" min="0" max="52" value="{{ old('max_posting_age_weeks', $settings['max_posting_age_weeks']) }}">
        </label>
        <label>Days
            <input type="number" name="max_posting_age_days" min="0" max="30" value="{{ old('max_posting_age_days', $settings['max_posting_age_days']) }}">
        </label>
        <p>Find jobs posted within this many weeks plus this many days. 1 week and 0 days is 7 days. 2 weeks and 3 days is 17 days. Weeks can be 0 to 52, and days can be 0 to 30.</p>
        <label><input type="checkbox" name="dry_run" value="1" style="width:auto" @checked(old('dry_run', $settings['dry_run']))> Dry-run (blocks emails to employers)</label>
        <label>Daily run time<input type="time" name="run_time" value="{{ old('run_time', $settings['run_time']) }}"></label>
        <label>Timezone<input name="timezone" value="{{ old('timezone', $settings['timezone']) }}"></label>
        <label>Notification email<input type="email" name="notify_email" value="{{ old('notify_email', $settings['notify_email']) }}"></label>
        <label>Search queries, one per line<textarea name="queries" rows="8">{{ old('queries', $settings['queries']) }}</textarea></label>
        <fieldset>
            <legend>Sources</legend>
            @foreach (['jsearch' => 'JSearch', 'remotive' => 'Remotive', 'remoteok' => 'Remote OK', 'wwr' => 'We Work Remotely', 'adzuna' => 'Adzuna', 'indeed' => 'Indeed', 'linkedin' => 'LinkedIn'] as $key => $label)
                <label><input type="checkbox" name="sources[{{ $key }}]" value="1" style="width:auto" @checked(old('sources.'.$key, $settings['sources'][$key] ?? false))> {{ $label }}</label>
            @endforeach
        </fieldset>
        <p>Indeed and LinkedIn use the same JSearch key. JobPilot can find those listings. It still does not submit an Indeed or LinkedIn form.</p>
        <button type="submit">Save settings</button>
    </form>
@endsection
