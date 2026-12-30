<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#047857">
    <title>@yield('title', __('Shop — Everything you love'))</title>
    @include('layouts.partials.seo')
    @include('layouts.partials.pwa')

    {{-- Instrument Sans is self-hosted through Vite; no external font requests. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="shop-body flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
    <a class="shop-skip-link" href="#main-content">{{ __('Skip to content') }}</a>

    @if (session()->has('status'))
        <div class="shop-container" style="margin-top:1rem">
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        </div>
    @endif

    @include('layouts.partials.site-header')

    <div class="flex-1">
        @yield('content')
    </div>

    @include('layouts.partials.site-footer')

    @stack('scripts')
    @if (class_exists(\Livewire\Livewire::class))
        @livewireScripts
    @endif
</body>
</html>
