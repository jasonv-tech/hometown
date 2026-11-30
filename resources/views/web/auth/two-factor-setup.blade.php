<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-factor sign-in · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app" data-page="two-factor-setup" data-next="{{ session('url.intended', '/dashboard/v2') }}"></div>
</body>
</html>
