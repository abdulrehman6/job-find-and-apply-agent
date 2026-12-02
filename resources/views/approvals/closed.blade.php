@extends('layouts.guest')
@section('content')
    <h1>JobPilot</h1>
    <p>{{ $message }}</p>
    <p><a href="{{ route('login') }}">Open the dashboard</a></p>
@endsection
