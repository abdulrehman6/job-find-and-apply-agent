@extends('layouts.app')
@section('content')
    <h1>{{ $job->title }}</h1>
    <p>{{ $job->company }} · {{ $job->location }} · {{ $job->work_type }} · {{ $job->source }}</p>
    <p><a href="{{ $job->job_link }}" rel="noopener">Open the original posting</a></p>
    @if ($job->score)
        <div class="card">
            <p>Score {{ $job->score->score }} · fit {{ $job->score->fit ? 'yes' : 'no' }} · {{ $job->score->apply_method->value }}</p>
            <p>{{ $job->score->why }}</p>
            <p>Matched: {{ implode(', ', $job->score->matched_skills ?? []) }}</p>
            <p>Missing: {{ implode(', ', $job->score->missing_skills ?? []) }}</p>
            @if ($job->score->deal_breakers)
                <p>Deal-breakers: {{ implode(', ', $job->score->deal_breakers) }}</p>
            @endif
        </div>
        @if (! in_array($job->status->value, ['applied', 'declined', 'expired'], true))
            <form method="POST" action="{{ route('jobs.cover-letter', $job) }}" class="card">
                @csrf
                @method('PUT')
                <label>Cover letter<textarea name="cover_letter" rows="12">{{ old('cover_letter', $job->score->cover_letter) }}</textarea></label>
                <button type="submit">Save cover letter</button>
            </form>
        @else
            <div class="card"><pre style="white-space:pre-wrap">{{ $job->score->cover_letter }}</pre></div>
        @endif
    @endif
    <div class="card">
        <h2>Description</h2>
        <div style="white-space:pre-wrap">{{ $job->description }}</div>
    </div>
    @if ($job->status->value === 'pending_approval')
        <form method="POST" action="{{ route('jobs.approve', $job) }}" style="display:inline">@csrf<button type="submit">Approve</button></form>
        <form method="POST" action="{{ route('jobs.decline', $job) }}" style="display:inline">@csrf<button class="secondary" type="submit">Decline</button></form>
    @endif
    @if ($job->application && $job->application->dry_run)
        <form method="POST" action="{{ route('jobs.send', $job) }}">@csrf<button type="submit">Send application</button></form>
        <p>Dry-run held this application. Turn dry-run off in Settings, then send it.</p>
    @endif
    @if ($job->status->value === 'manual_submit_pending')
        <form method="POST" action="{{ route('applications.mark', $job) }}">@csrf<button type="submit">Mark as applied</button></form>
    @endif
@endsection
