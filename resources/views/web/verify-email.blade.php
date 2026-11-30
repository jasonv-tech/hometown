<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify your email · Hometown Workforce</title>
    <link rel="icon" type="image/png" href="/favicon.ico">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="bg-background text-foreground min-h-screen">
    <div id="app"
         data-page="verify-email"
         data-user="{{ json_encode($user) }}"
         data-email="{{ $email }}"
         data-invite-company="{{ $inviteCompany ?? '' }}"
         data-invite-brand-color="{{ $inviteBrandColor ?? '' }}"
    ></div>
</body>
</html>
