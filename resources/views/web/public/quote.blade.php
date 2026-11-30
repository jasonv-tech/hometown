@php
    $title = 'Quote ' . $quote['number'] . ($quote['company']['name'] ? ' from ' . $quote['company']['name'] : '');
    $cspNonce = request()->attributes->get('csp_nonce');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title }}</title>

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
    {{-- Only what PublicQuoteResource lists; never the model. --}}
    <div
        id="web-app"
        data-page="public-quote"
        data-quote="{{ json_encode($quote) }}"
    ></div>
</body>
</html>
