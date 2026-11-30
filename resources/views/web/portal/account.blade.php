<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Account · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="account-manager"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-skills="{{ json_encode($skills ?? []) }}"
         data-equipment="{{ json_encode($equipment ?? []) }}"
         data-company="{{ json_encode($company ?? null) }}"
         data-specialties="{{ json_encode($specialties ?? []) }}"
         data-notification-settings="{{ json_encode(\App\Http\Controllers\Web\NotificationSettingsController::settingsOf(auth()->user())) }}"
         data-focus="{{ $focus ?? request('focus', '') }}">
    </div>
</body>
</html>
