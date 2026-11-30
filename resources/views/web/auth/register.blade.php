<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create your account · Hometown Workforce</title>
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ \App\Support\SiteHost::url('/register') }}">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    {{-- WebAuthController::registrationInvite: a pro's invitation to a customer, or a contractor's to a contractor. --}}
    <div id="web-app"
         data-page="register"
         data-invite="{{ $invite ? json_encode($invite) : '' }}"></div>
</body>
</html>
