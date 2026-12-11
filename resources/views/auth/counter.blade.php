@extends('layouts.guest')
@section('title', 'Counter sign in')
@section('content')
    <h1>Counter sign in</h1>
    <p class="muted">Pick your name and enter your 4-digit PIN.</p>
    <form method="POST" action="{{ route('counter.login.store') }}" class="form">
        @csrf
        <fieldset class="staff-picker">
            <legend class="sr-only">Your name</legend>
            @forelse ($staff as $person)
                <label class="staff-picker__option">
                    <input type="radio" name="user_id" value="{{ $person->id }}" @checked(old('user_id') == $person->id) required>
                    <span>{{ $person->name }}</span>
                </label>
            @empty
                <p class="muted">No counter staff yet. GIA adds them under Vendors &amp; users.</p>
            @endforelse
        </fieldset>
        <label>PIN
            <input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required class="code-input">
        </label>
        @error('pin')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="btn btn--primary">Start shift</button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">Staff sign in</a></p>
@endsection
