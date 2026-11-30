<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Earnings · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-earnings"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-period="{{ $period }}"
         data-range="{{ json_encode($range) }}"
         data-no-company="{{ !empty($noCompany) ? 'true' : 'false' }}"
         data-series="{{ json_encode($series) }}"
         data-by-service="{{ json_encode($byService) }}"
         data-totals="{{ json_encode($totals) }}"
         data-goal="{{ json_encode($goal ?? null) }}">
    </div>
</body>
</html>
