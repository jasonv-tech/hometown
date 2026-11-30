<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/portal/main.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="{{ $page }}"
         data-portal="{{ $portal ?? 'developer' }}"
         data-api-host="{{ config('platform.host') }}"
         data-user="{{ json_encode($user) }}"
         data-props="{{ json_encode($props) }}"
         data-profile-context="{{ json_encode($profileContext ?? null) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}">
    </div>
</body>
</html>
