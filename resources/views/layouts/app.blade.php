@php($user = auth()->user())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · GIA Cafeteria</title>
    <link rel="icon" href="{{ asset('img/gia-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <header class="top">
        <a class="brand" href="{{ route('home') }}" style="text-decoration:none"><img class="mark" src="{{ asset('img/gia-mark.png') }}" alt="GIA logo">GIA Cafeteria</a>
        <span class="user-role">{{ $user->role->label() }}</span>
    </header>
    <div class="shell">
        <nav class="side" aria-label="Sections">
            <div class="who">
                <img class="plogo" src="{{ asset('img/gia-mark.png') }}" alt="">
                <span><b>{{ $user->name }}</b><span class="small muted">{{ $user->role->label() }}</span><br>
                    @unless ($user->role->usesPin())<a class="link small" href="{{ route('password.change') }}">Change password</a> · @endunless
                    <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="link small">{{ $user->role->usesPin() ? 'End shift' : 'Sign out' }}</button></form>
                </span>
            </div>
            @include('layouts.nav', ['role' => $user->role])
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="nav so">Sign out</button></form>
        </nav>
        <main id="main" @hasSection('compact') class="compact" @endif>
            @hasSection('compact') @else
            <div class="head">
                <div>
                    <h1>@hasSection('heading') @yield('heading') @else @yield('title', 'Dashboard') @endif</h1>
                    @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
                </div>
                <div class="row">@yield('actions')</div>
            </div>
            @endif
            @if (session('status') && ! request()->routeIs('admin.users.*', 'counter.*'))<p class="notice" role="status">{{ session('status') }}</p>@endif
            @yield('content')
        </main>
    </div>
    <script src="{{ asset('js/ui.js') }}?v={{ filemtime(public_path('js/ui.js')) }}" defer></script>
    <script src="{{ asset('js/panels.js') }}?v={{ filemtime(public_path('js/panels.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
