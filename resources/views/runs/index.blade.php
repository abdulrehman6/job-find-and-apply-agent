@extends('layouts.app')
@section('content')
    <h1>Run logs</h1>
    <form method="POST" action="{{ route('runs.store') }}">@csrf<button type="submit">Run now</button></form>
    @foreach ($runs as $run)
        <div class="card">
            <strong>#{{ $run->id }} {{ $run->type }} · {{ $run->status->value }}</strong>
            <p>{{ $run->started_at }} @if($run->finished_at) to {{ $run->finished_at }} @endif @if($run->dry_run) · dry-run @endif</p>
            @if ($run->error)<p>{{ $run->error }}</p>@endif
            @if ($run->stats)
                <p>Found {{ $run->stats['found'] ?? 0 }}, new {{ $run->stats['inserted'] ?? 0 }}, scored {{ $run->stats['scored'] ?? 0 }}, pending {{ $run->stats['pending_approval'] ?? 0 }}, failed sources {{ count($run->stats['failed_sources'] ?? []) }}.</p>
                @foreach (array_slice($run->stats['failed_sources'] ?? [], 0, 5) as $failure)
                    <p>{{ $failure['source'] ?? 'source' }}: {{ $failure['error'] ?? '' }}</p>
                @endforeach
            @endif
        </div>
    @endforeach
    {{ $runs->links() }}
@endsection
