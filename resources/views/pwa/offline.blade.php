<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#047857">
    <title>{{ __('You are offline — Shop') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f8fafc; color: #0f172a; padding: 1.5rem; box-sizing: border-box; }
        main { max-width: 26rem; text-align: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 1.5rem; padding: 2.5rem 2rem; }
        img { width: 72px; height: 72px; }
        h1 { font-size: 1.5rem; margin: 1rem 0 0.5rem; }
        p { color: #475569; line-height: 1.6; }
        a { display: inline-block; margin-top: 1.25rem; background: #047857; color: #fff; text-decoration: none; font-weight: 600; padding: 0.75rem 1.5rem; border-radius: 999px; }
    </style>
</head>
<body>
    <main>
        <img src="/icons/icon-192.png" alt="">
        <h1>{{ __('You are offline') }}</h1>
        <p>{{ __('Shop needs a connection to show fresh prices and stock. Check your connection and try again.') }}</p>
        <a href="/">{{ __('Try again') }}</a>
    </main>
</body>
</html>
