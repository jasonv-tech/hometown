<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Calendar · Hometown Workforce</title>
        @include('partials.theme-boot')
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-calendar"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-no-company="{{ !empty($noCompany) ? 'true' : 'false' }}"
         data-availability="{{ json_encode($availability) }}"
         data-jobs="{{ json_encode($jobs ?? []) }}">
    </div>
</body>
</html>
