@extends('layouts.guest')
@section('title', 'Enter code')
@section('content')
    <h1>Check your email</h1>
    <p class="muted">We sent you a 6-digit code. It expires in 10 minutes.</p>
    @if (session('login.dev_code'))
        <p class="notice">Test environment: your code is <strong>{{ session('login.dev_code') }}</strong>. Real email is off here.</p>
    @endif
    <form method="POST" action="{{ route('login.code.verify') }}" class="form">
        @csrf
        <label>Sign-in code
            <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" class="code-input">
        </label>
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="btn btn--primary">Sign in</button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">Start again</a></p>
@endsection
