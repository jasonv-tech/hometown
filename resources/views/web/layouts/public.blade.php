@php
    /** @var array $seo */
    $seo = $seo ?? [];
    $title = $seo['title'] ?? 'Hometown Workforce';
    $description = $seo['description'] ?? 'A marketplace connecting homeowners with trusted local contractors.';
    $canonical = $seo['canonical'] ?? url()->current();
    $robots = $seo['robots'] ?? 'index, follow';
    $og = $seo['og'] ?? [];
    $twitter = $seo['twitter'] ?? [];
    $jsonLd = $seo['jsonLd'] ?? [];
    $dataPage = $seo['page'] ?? 'splash';
    $cspNonce = request()->attributes->get('csp_nonce');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonical }}">

    {{-- Open Graph --}}
    <meta property="og:site_name" content="{{ $og['site_name'] ?? 'Hometown Workforce' }}">
    <meta property="og:type" content="{{ $og['type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $og['title'] ?? $title }}">
    <meta property="og:description" content="{{ $og['description'] ?? $description }}">
    <meta property="og:url" content="{{ $og['url'] ?? $canonical }}">
    <meta property="og:image" content="{{ $og['image'] ?? url('/images/og-default.jpg') }}">
    <meta property="og:locale" content="{{ $og['locale'] ?? 'en_US' }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="{{ $twitter['card'] ?? 'summary_large_image' }}">
    <meta name="twitter:site" content="{{ $twitter['site'] ?? '@hometownworkforce' }}">
    <meta name="twitter:title" content="{{ $twitter['title'] ?? $title }}">
    <meta name="twitter:description" content="{{ $twitter['description'] ?? $description }}">
    <meta name="twitter:image" content="{{ $twitter['image'] ?? url('/images/og-default.jpg') }}">

    {{-- Theme color follows current theme (script below rewrites if user prefers dark) --}}
    {{-- The offer every page quotes, from config/offer.php (read by resources/js/web/lib/offer.ts). --}}
    <meta name="hw-offer" content="{{ json_encode(['free_until' => \App\Support\Offer::freeUntilLabel(), 'price_after' => \App\Support\Offer::priceAfter(), 'pro_price' => \App\Support\Offer::proPrice()]) }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0B0F1A" media="(prefers-color-scheme: dark)">

    {{-- Favicon & app icons --}}
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @include('partials.theme-boot')

    @include('partials.json-ld', ['jsonLd' => $jsonLd])

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased">
    <div
        id="web-app"
        data-page="{{ $dataPage }}"
        data-auth-nav="{{ json_encode(\App\Http\Support\SiteNav::for(auth()->user())) }}"
        @isset($honeypot) data-honeypot="{{ json_encode($honeypot) }}" @endisset
        @isset($sender) data-sender="{{ json_encode($sender) }}" @endisset
        @isset($store) data-store="{{ json_encode($store) }}" @endisset
        @isset($developers) data-developers="{{ json_encode($developers) }}" @endisset
        @isset($requestDetail) data-request-detail="{{ json_encode($requestDetail) }}" @endisset
    ></div>

    {{--
      Crawler-only description, inside <noscript> so real users NEVER see it
      (no flash, no modal) but crawlers / the Google OAuth verifier reading
      the page without JS still get a full description + privacy link.
    --}}
    <noscript>
        <div style="max-width:760px;margin:0 auto;padding:48px 20px;font-family:system-ui,sans-serif;line-height:1.6;color:#333;">
            <h1 style="font-size:1.6rem;margin:0 0 .5rem;color:#111;">Hometown Workforce</h1>
            <p>
                Hometown Workforce is a marketplace that connects homeowners with
                trusted local contractors for home-service projects. Homeowners
                describe a project and get matched with vetted local pros, request
                estimates, book appointments, and message contractors directly.
                Contractors manage their jobs, customers, estimates, invoices, and
                schedule, and grow their business through referrals.
            </p>
            <p>
                When you sign in with Google, we use your name and email address only
                to create and secure your account. We do not sell your personal data.
                See our <a href="/privacy-policy">Privacy Policy</a>.
            </p>
        </div>
    </noscript>
</body>
</html>
