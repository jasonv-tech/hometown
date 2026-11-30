@php
    $title = ($company['name'] ?? 'Business') . ' · Hometown Workforce';
    $description = $company['bio'] ?? ('Book services from ' . ($company['name'] ?? 'this business'));
    $cspNonce = request()->attributes->get('csp_nonce');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 160) }}">

    {{-- Open Graph --}}
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 160) }}">
    <meta property="og:type" content="business.business">
    @if(!empty($company['logo_url']))
        <meta property="og:image" content="{{ $company['logo_url'] }}">
    @endif

    <link rel="icon" href="/favicon.ico">

    <style>
        @font-face {
            font-family: 'Inter';
            src: url('/fonts/Inter-Variable.woff2') format('woff2-variations');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
    </style>

    @include('partials.theme-boot')

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div
        id="web-app"
        data-page="booking-profile"
        data-company="{{ json_encode($company) }}"
        data-listings="{{ json_encode($listings) }}"
        data-reviews="{{ json_encode($reviews) }}"
    ></div>
</body>
</html>
