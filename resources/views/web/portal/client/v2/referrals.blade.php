<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Referrals · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div id="web-app"
         data-page="client-referrals"
         data-user="{{ json_encode(\App\Http\Resources\Portal\PortalUserResource::forPage(auth()->user())) }}"
         data-profile-context="{{ json_encode($profileContext ?? []) }}"
         data-setup-progress="{{ json_encode($setupProgress ?? null) }}"
         data-referral-code="{{ $referral_code }}"
         data-referral-link="{{ $referral_link }}"
         data-referrals="{{ json_encode($referrals) }}"
         data-total-referrals="{{ $total_referrals }}"
         data-subscribed-referrals="{{ $subscribed_referrals }}"
         data-referred-free-days="{{ $referred_free_days }}"
         data-reward-days="{{ $reward_days }}"
         data-max-rewards="{{ $max_rewards }}">
    </div>
</body>
</html>
