@extends('layouts.guest')
@section('title', 'Choose a new password')
@section('content')
    <h1>Choose a new password</h1>
    <p class="muted">At least 10 characters, with letters and numbers.</p>
    <form method="POST" action="{{ route('password.store') }}" class="form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>Email
            <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>New password
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label>Confirm new password
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button type="submit" class="btn btn--primary">Save password</button>
    </form>
@endsection
