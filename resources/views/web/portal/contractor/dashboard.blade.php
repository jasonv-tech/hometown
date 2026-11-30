<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard · Hometown Workforce</title>
        @include('partials.theme-boot')
        @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-dashboard"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-stats="{{ json_encode($stats) }}"
         data-upcoming-appointments="{{ json_encode($upcomingAppointments) }}"
         data-past-due-appointments="{{ json_encode($pastDueAppointments) }}"
         data-recent-reviews="{{ json_encode($recentReviews) }}"
         data-booking-url="{{ $bookingUrl ?? '' }}"
         data-week-ahead="{{ json_encode($weekAhead ?? null) }}"
         data-progress="{{ json_encode($progress) }}"
         data-active-quests="{{ json_encode($activeQuests) }}"
         data-completed-quests-count="{{ $completedQuestsCount }}"
         data-rank="{{ json_encode($rank) }}"
         data-rank-summary="{{ json_encode($rankSummary ?? null) }}"
         data-crm="{{ json_encode($crmData ?? []) }}">
    </div>
</body>
</html>
