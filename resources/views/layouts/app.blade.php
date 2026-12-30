<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#047857">

    <title>{{ $seo['title'] ?? $title ?? config('app.name', 'Shop') }}</title>
    @include('layouts.partials.seo')
    @include('layouts.partials.pwa')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:start-3 focus:z-50 focus:rounded-full focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        {{ __('Skip to content') }}
    </a>

    @include('layouts.partials.site-header')

    @if (session()->has('status'))
        <div class="mx-auto w-full max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
            <div role="status" class="rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900">
                {{ session('status') }}
            </div>
        </div>
    @endif

    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    @include('layouts.partials.site-footer')

    @livewireScripts
</body>
</html>
