<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · GIA Cafeteria</title>
    <link rel="icon" href="{{ asset('img/gia-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <header class="top">
        <a class="brand" href="{{ route('login') }}" style="text-decoration:none"><img class="mark" src="{{ asset('img/gia-mark.png') }}" alt="GIA logo">GIA Cafeteria</a>
    </header>
    <div class="login">
        <section class="lside">
            <div>
                <span class="hlogo"><img src="{{ asset('img/gia-logo.png') }}" alt="{{ config('cafeteria.school_name') }}"></span>
                <h1>Cafeteria accounts</h1>
                <p>Prepaid balances for every student. The vendor serves and tops up, parents stay informed, and GIA oversees it all.</p>
            </div>
            <div class="stripe" style="border-radius:99px;overflow:hidden" aria-hidden="true"><i style="background:#5F8C1B"></i><i style="background:#9BB2B9"></i><i style="background:#701D20"></i><i style="background:#4D6173"></i></div>
        </section>
        <section class="lform">
            <div class="lcard">
                <img class="ico" src="{{ asset('img/gia-mark.png') }}" alt="">
                @php($as = $as ?? request('as', 'admin'))
                <div class="chips" aria-label="Who is signing in">
                    @foreach (['admin' => 'GIA admin', 'clinic' => 'Health clinic', 'vendor' => 'Vendor manager'] as $key => $label)
                        <a class="chip" href="{{ route('login', ['as' => $key]) }}" aria-pressed="{{ $as === $key ? 'true' : 'false' }}">{{ $label }}</a>
                    @endforeach
                    <a class="chip" href="{{ route('counter.login') }}" aria-pressed="{{ $as === 'counter' ? 'true' : 'false' }}">Counter (PIN)</a>
                </div>
                @yield('content')
            </div>
        </section>
    </div>
    @stack('scripts')
</body>
</html>
