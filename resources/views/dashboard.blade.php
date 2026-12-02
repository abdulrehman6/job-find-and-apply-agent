@extends('layouts.app')
@section('content')
    <h1>Dashboard</h1>
    <div class="grid">
        <div class="card"><strong>{{ $counts['today'] }}</strong><div>Found today</div></div>
        <div class="card"><strong>{{ $counts['pending'] }}</strong><div>Waiting for you</div></div>
        <div class="card"><strong>{{ $counts['manual'] }}</strong><div>Manual submit</div></div>
        <div class="card"><strong>{{ $counts['applied'] }}</strong><div>Applied</div></div>
    </div>
    <div class="card">
        <h2>Last run</h2>
        @if ($lastRun)
            <p>{{ $lastRun->status->value }} · started {{ $lastRun->started_at }} @if($lastRun->dry_run) · dry-run @endif</p>
            @if ($lastRun->error)
                <p>{{ $lastRun->error }}</p>
            @endif
        @else
            <p>No run yet.</p>
        @endif
        <form method="POST" action="{{ route('runs.store') }}">
            @csrf
            <button type="submit">Run now</button>
        </form>
        <p>Each click processes one small batch. The every-minute cron continues the rest.</p>
    </div>
@endsection
