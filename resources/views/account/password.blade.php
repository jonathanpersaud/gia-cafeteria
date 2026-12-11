@extends('layouts.app')
@section('title', 'Change password')
@section('content')
    @if ($forced)
        <p class="notice">You're using a temporary password. Choose your own to continue.</p>
    @endif
    <form method="POST" action="{{ route('password.update') }}" class="panel form narrow">
        @csrf
        @method('PUT')
        <label>{{ $forced ? 'Temporary password' : 'Current password' }}
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        @error('current_password')<p class="error">{{ $message }}</p>@enderror
        <label>New password <span class="muted small">(at least 10 characters, letters and numbers)</span>
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label>Confirm new password
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button type="submit" class="btn btn--primary">Save password</button>
    </form>
@endsection
