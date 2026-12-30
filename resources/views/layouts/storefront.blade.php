<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#08bd4b">
    <meta name="description" content="Shop — everything you love, all in one place.">
    <title>@yield('title', 'Shop — Everything you love')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="shop-body antialiased">
    <a class="shop-skip-link" href="#main-content">Skip to content</a>

    @if (session()->has('status'))
        <div class="shop-container" style="margin-top:1rem">
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        </div>
    @endif

    @yield('content')

    @stack('scripts')
    @if (class_exists(\Livewire\Livewire::class))
        @livewireScripts
    @endif
</body>
</html>
