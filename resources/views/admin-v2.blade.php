<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-admin-v2>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'Hometown') }} · Admin</title>

    {{-- The site's and the portals' face, so the panel reads as the same product. --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700|ibm-plex-mono:400,500&display=swap" rel="stylesheet">

    @viteReactRefresh
    @include('partials.fonts')
    @vite(['resources/css/app.css', 'resources/js/admin/main.tsx'])
    @inertiaHead
</head>
<body class="bg-[hsl(var(--v2-surface-0))] text-[hsl(var(--v2-fg))] antialiased">
    @inertia
</body>
</html>
