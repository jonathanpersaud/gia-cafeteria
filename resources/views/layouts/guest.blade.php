<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · GIA Cafeteria</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest">
    <main class="auth-card">
        <div class="brand brand--stacked">
            <span class="brand__mark" aria-hidden="true">G</span>
            <div>
                <div class="brand__name">GIA Cafeteria</div>
                <div class="brand__school">{{ config('cafeteria.school_name') }}</div>
            </div>
        </div>
        @yield('content')
    </main>
</body>
</html>
