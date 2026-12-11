@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
    <h1>Reset your password</h1>
    <p class="muted">Enter your work email and we'll send you a link. Counter staff: ask GIA to reset your PIN.</p>
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @if (session('dev_reset_link'))
        <p class="notice">Test environment, email is off: <a href="{{ session('dev_reset_link') }}">open your reset link</a>.</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="form">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="btn btn--primary">Send reset link</button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
