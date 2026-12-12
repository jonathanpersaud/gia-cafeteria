@extends('layouts.guest')
@section('title', 'Enter code')
@section('content')
    <h2>Check your email</h2>
    <p class="muted small" style="margin:0">We sent you a 6-digit code. It expires in 10 minutes.</p>
    @if (session('login.dev_code'))
        <p class="notice">Test environment: your code is <b>{{ session('login.dev_code') }}</b>. Real email is off here.</p>
    @endif
    <form method="POST" action="{{ route('login.code.verify') }}" class="grid" style="gap:12px">
        @csrf
        <label class="f">Sign-in code
            <input class="i" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" style="letter-spacing:.4em;text-align:center;font-size:22px;font-weight:700">
        </label>
        @error('code')<p class="ferr">{{ $message }}</p>@enderror
        <button type="submit" class="btn pri confirm" style="min-height:52px;font-size:16px">Sign in</button>
    </form>
    <a class="link" href="{{ route('login') }}" style="text-align:center">Start again</a>
@endsection
