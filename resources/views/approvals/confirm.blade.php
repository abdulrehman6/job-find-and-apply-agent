@extends('layouts.guest')
@section('content')
    <h1>{{ $action === 'approve' ? 'Approve this job?' : 'Decline this job?' }}</h1>
    <p><strong>{{ $approval->listing->title }}</strong> at {{ $approval->listing->company }}</p>
    <p>{{ $approval->listing->location }} · score {{ $approval->listing->score->score ?? '—' }}</p>
    <p>Email scanners only open links. The choice is saved when you press the button.</p>
    <form method="POST" action="{{ $postUrl }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="decision" value="{{ $action }}">
        <button type="submit">{{ $action === 'approve' ? 'Confirm approval' : 'Confirm decline' }}</button>
    </form>
@endsection
