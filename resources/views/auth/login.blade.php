@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
    @php($who = ['admin' => 'GIA Super Admin', 'clinic' => 'GIA Admin / Health clinic', 'vendor' => 'Vendor Manager'][request('as', 'admin')] ?? 'GIA Super Admin')
    <h2>Sign in</h2>
    <p class="muted small" style="margin:0">{{ $who }} · {{ request()->getHost() }}</p>
    @if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login.store') }}" class="grid" style="gap:12px">
        @csrf
        <label class="f">Email
            <input class="i" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <label class="f">Password
            <input class="i" type="password" name="password" required autocomplete="current-password">
        </label>
        @error('email')<p class="ferr">{{ $message }}</p>@enderror
        <label class="row small"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        <button type="submit" class="btn pri confirm" style="min-height:52px;font-size:16px">Continue</button>
    </form>
    <a class="link" href="{{ route('password.request') }}" style="text-align:center">Forgot password?</a>
    <p class="small muted" style="margin:0;text-align:center">We'll email you a 6-digit code to finish signing in.</p>
@endsection
