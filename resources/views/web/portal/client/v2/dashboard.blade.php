<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Home · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="client-dashboard"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-upcoming="{{ json_encode($upcoming) }}"
         data-waiting="{{ json_encode($waiting ?? null) }}"
         data-recent-completed="{{ json_encode($recentCompleted) }}"
         data-pending-reviews="{{ json_encode($pendingReviews) }}"
         data-outstanding-invoices="{{ json_encode($outstandingInvoices) }}"
         data-recent-ai-chats="{{ json_encode($recentAiChats) }}"
         data-favorite-companies="{{ json_encode($favoriteCompanies ?? []) }}"
         data-connected-companies="{{ json_encode($connectedCompanies ?? []) }}"
         data-pending-invite="{{ json_encode($pendingInvite ?? null) }}"
         data-stats="{{ json_encode($stats) }}">
    </div>
</body>
</html>
