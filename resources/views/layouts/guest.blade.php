<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Akses Portal') — Svara Hotel & Suites</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Manrope', sans-serif; background-color: #181512; color: #1C1917; }
        .font-editorial { font-family: 'Cormorant Garamond', Georgia, serif; font-weight: 600; letter-spacing: -0.005em; font-variant-numeric: lining-nums; }
    </style>
</head>
<body class="antialiased min-h-screen bg-[#181512] text-stone-900">
    @if(request()->routeIs('login', 'register'))
        @include('auth._sliding-auth', [
            'initialMode' => request()->routeIs('register') ? 'register' : 'login'
        ])
    @else
        <div class="min-h-screen flex flex-col justify-center items-center p-5 bg-[#FAF9F6]">
            <div class="w-full max-w-md svara-card p-7 sm:p-8 shadow-xl">
                <div class="flex items-center justify-between gap-3 mb-6">
                    <a href="{{ route('explore') }}" title="Svara Hotel & Suites" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/logo.jpg') }}"
                             alt="Logo Svara Hotel & Suites"
                             class="w-8 h-8 rounded-[9px] object-cover border border-stone-300 shrink-0">
                        <span class="font-editorial text-2xl text-stone-900 leading-none">Svara Hotel</span>
                    </a>
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-amber-800 hover:underline shrink-0">Kembali Masuk</a>
                </div>
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </div>
    @endif
    <x-toast-notification />
    @stack('scripts')
</body>
</html>