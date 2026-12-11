@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
    <h1>Staff sign in</h1>
    <p class="muted">GIA admin, health clinic and vendor managers.</p>
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login.store') }}" class="form">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <label class="checkbox"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <a href="{{ route('password.request') }}" class="small-link">Forgot password?</a>
        <button type="submit" class="btn btn--primary">Continue</button>
    </form>
    <p class="auth-switch">Counter staff? <a href="{{ route('counter.login') }}">Sign in on the counter</a></p>
@endsection
