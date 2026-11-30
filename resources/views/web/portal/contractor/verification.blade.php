<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verification · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="contractor-verification"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-verification-status="{{ $verification_status ?? 'unverified' }}"
         data-rejection-reason="{{ $rejection_reason ?? '' }}"
         data-submitted-at="{{ $submitted_at ?? '' }}"
         data-reviewed-at="{{ $reviewed_at ?? '' }}"
         data-documents="{{ json_encode($documents ?? []) }}">
    </div>
</body>
</html>
