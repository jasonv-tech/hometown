<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · Hometown Workforce</title>
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ \App\Support\SiteHost::url('/login') }}">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app" data-page="login" data-email="{{ session('login_email') }}"></div>
</body>
</html>
