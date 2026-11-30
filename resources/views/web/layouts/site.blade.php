{{--
    Server-rendered public pages (help center, legal pages, support, errors)
    inside the same header and footer as the React site. The header and footer
    are the React components themselves, mounted into the two slots below, so
    the site keeps one of each.
--}}
@php($cspNonce = request()->attributes->get('csp_nonce'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('meta-tags')
        {{-- The service pages bring their own title, description, canonical and social tags. --}}
        @yield('meta-tags')
    @else
        <title>@yield('title') · Hometown Workforce</title>
        <meta name="description" content="@yield('description', 'Hometown Workforce connects homeowners with local pros our team has verified.')">
        {{-- Without it Google picks a version itself ("duplicate without user-selected canonical"); always the app's own host. --}}
        <link rel="canonical" href="{{ \App\Support\SiteHost::url('/'.ltrim(request()->path(), '/')) }}">
    @endif
    @yield('json-ld')
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0B0F1A" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <style @if($cspNonce) nonce="{{ $cspNonce }}" @endif>
        @font-face {
            font-family: 'Inter';
            src: url('/fonts/Inter-Variable.woff2') format('woff2-variations');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
    </style>
    @include('partials.theme-boot')
    @stack('head')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/site-chrome.tsx'])
</head>
<body class="antialiased bg-background text-foreground">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground focus:outline-none">Skip to content</a>

    {{-- The header is fixed; this slot keeps its 64px so nothing jumps when it mounts. --}}
    <div id="site-header" class="h-16" data-auth-nav="{{ json_encode(\App\Http\Support\SiteNav::for(auth()->user())) }}"></div>

    <main id="main-content" class="min-h-[60vh]">
        @yield('content')
    </main>

    <div id="site-footer"></div>

    @stack('scripts')
</body>
</html>
