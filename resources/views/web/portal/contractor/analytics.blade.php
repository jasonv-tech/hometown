<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reports · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-analytics"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-period="{{ $period }}"
         data-range="{{ json_encode($range) }}"
         data-no-company="{{ !empty($noCompany) ? 'true' : 'false' }}"
         data-revenue-series="{{ json_encode($revenueSeries) }}"
         data-jobs-by-status="{{ json_encode($jobsByStatus) }}"
         data-funnel="{{ json_encode($funnel) }}"
         data-top-services="{{ json_encode($topServices) }}"
         data-rating-trend="{{ json_encode($ratingTrend) }}">
    </div>
</body>
</html>
