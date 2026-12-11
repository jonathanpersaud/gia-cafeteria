@php($user = auth()->user())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · GIA Cafeteria</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand__mark" aria-hidden="true">G</span>
            <span class="brand__name">GIA Cafeteria</span>
        </a>
        <span class="topbar__role">{{ $user->role->label() }}</span>
    </header>
    <div class="shell">
        <nav class="sidebar" aria-label="Main">
            @include('layouts.nav', ['role' => $user->role])
            <div class="sidebar__user">
                <span class="avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                <div>
                    <div class="sidebar__name">{{ $user->name }}</div>
                    @unless ($user->role->usesPin())
                        <a href="{{ route('password.change') }}" class="small-link">Change password</a> ·
                    @endunless
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="link">Sign out</button>
                    </form>
                </div>
            </div>
        </nav>
        <main class="content">
            <h1>@yield('title', 'Dashboard')</h1>
            @if (session('status') && ! request()->routeIs('admin.users.*', 'counter.*'))
                <p class="notice">{{ session('status') }}</p>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
