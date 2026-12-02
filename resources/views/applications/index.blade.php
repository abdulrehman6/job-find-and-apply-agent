@extends('layouts.app')
@section('content')
    <h1>Applications</h1>
    <div class="card">
        <table>
            <thead><tr><th>Job</th><th>Channel</th><th>Status</th><th>When</th></tr></thead>
            <tbody>
            @forelse ($applications as $application)
                <tr>
                    <td><a href="{{ route('jobs.show', $application->listing) }}">{{ $application->listing->title }}</a><br>{{ $application->to_email }}</td>
                    <td>{{ $application->channel }}</td>
                    <td>{{ $application->status->value }}@if($application->error)<br>{{ $application->error }}@endif</td>
                    <td>{{ $application->sent_at ?? $application->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No applications yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $applications->links() }}
    </div>
@endsection
