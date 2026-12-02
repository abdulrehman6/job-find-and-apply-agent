@extends('layouts.app')
@section('content')
    <h1>Jobs</h1>
    <form method="GET" class="card">
        <label>Status
            <select name="status">
                <option value="">Any</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                @endforeach
            </select>
        </label>
        <label>Source<input name="source" value="{{ request('source') }}"></label>
        <label>Location<input name="location" value="{{ request('location') }}"></label>
        <label>Minimum score<input type="number" name="min_score" value="{{ request('min_score') }}"></label>
        <button type="submit">Filter</button>
    </form>
    <div class="card">
        <table>
            <thead><tr><th>Role</th><th>Where</th><th>Score</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($jobs as $job)
                <tr>
                    <td><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a><br>{{ $job->company }}</td>
                    <td>{{ $job->location }}<br>{{ $job->source }}</td>
                    <td>{{ $job->score->score ?? '—' }}</td>
                    <td>{{ $job->status->value }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No jobs match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $jobs->links() }}
    </div>
@endsection
