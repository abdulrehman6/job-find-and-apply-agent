@extends('layouts.guest')
@section('content')
    <h1>JobPilot</h1>
    <p>Sign in to review jobs. JobPilot never applies until you approve.</p>
    @if ($errors->any())
        <div class="errors">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>Password<input type="password" name="password" required></label>
        <label><input type="checkbox" name="remember" value="1" style="width:auto"> Remember this browser</label>
        <button type="submit">Log in</button>
    </form>
@endsection
