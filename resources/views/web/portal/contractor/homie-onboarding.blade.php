<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Set up your business · Hometown Workforce</title>
    <meta name="google-maps-api-key" content="{{ config('services.google.maps_api_key') }}">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body>
    <div id="web-app" data-page="homie-onboarding"></div>
</body>
</html>
