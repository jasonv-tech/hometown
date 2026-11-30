<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Quests · Hometown Workforce</title>
        @include('partials.theme-boot')
        @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-quests"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-progress="{{ json_encode($progress) }}"
         data-quests="{{ json_encode($allQuests) }}"
         data-badges="{{ json_encode($userBadges) }}"
         data-stats="{{ json_encode($stats) }}"
         data-rank-summary="{{ json_encode($rankSummary ?? null) }}">
    </div>
</body>
</html>
