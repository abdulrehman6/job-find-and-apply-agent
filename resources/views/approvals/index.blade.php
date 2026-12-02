@extends('layouts.app')
@section('content')
    <h1>Pending approvals</h1>
    @forelse ($jobs as $job)
        <div class="card">
            <h2><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h2>
            <p>{{ $job->company }} · {{ $job->location }} · score {{ $job->score->score ?? '—' }}</p>
            <p>{{ $job->score->why ?? '' }}</p>
            <form method="POST" action="{{ route('jobs.approve', $job) }}" style="display:inline">@csrf<button type="submit">Approve</button></form>
            <form method="POST" action="{{ route('jobs.decline', $job) }}" style="display:inline">@csrf<button class="secondary" type="submit">Decline</button></form>
        </div>
    @empty
        <p>Nothing is waiting for you.</p>
    @endforelse
    {{ $jobs->links() }}
@endsection
