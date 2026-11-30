<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daily brief · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="daily-briefing"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-no-company="{{ !empty($noCompany) ? 'true' : 'false' }}"
         data-stats="{{ json_encode($stats) }}"
         data-upcoming-appointments="{{ json_encode($upcomingAppointments) }}"
         data-to-close="{{ json_encode($toClose ?? []) }}"
         data-to-close-count="{{ (int) ($toCloseCount ?? 0) }}"
         data-progress="{{ json_encode($progress) }}"
         data-rank-summary="{{ json_encode($rankSummary ?? null) }}"
         data-active-quests="{{ json_encode($activeQuests) }}">
    </div>
</body>
</html>
