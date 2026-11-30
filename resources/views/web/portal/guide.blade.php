<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Guide · Hometown Workforce</title>
    <meta name="description" content="How to use Hometown Workforce: your account, the chat with Homie, appointments and jobs, and quests.">
    <link rel="canonical" href="{{ \App\Support\SiteHost::url('/guide') }}">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="platform-guide"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-auth-nav="{{ json_encode(\App\Http\Support\SiteNav::for(auth()->user())) }}">
    </div>
</body>
</html>
