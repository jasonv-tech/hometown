{{--
    Error pages. Self-contained on purpose: no database, no session and no
    built assets, so a 500 or a 503 still renders when those are what broke.
    It follows the site's look: the logo and the same type.
--}}
@php
    $code = $code ?? 500;
    $heading = $heading ?? 'Something went wrong';
    $message = $message ?? 'Something failed on our side. Try again in a minute.';
    $cspNonce = request()->attributes->get('csp_nonce');
    // Inside an account or the panel, the way back is to where they were working, not the marketing home.
    $back = match (true) {
        request()->is('dashboard', 'dashboard/*') => ['/dashboard/v2', 'Back to the panel'],
        request()->is('portal/contractor', 'portal/contractor/*') => ['/portal/contractor', 'Back to your dashboard'],
        request()->is('portal/client', 'portal/client/*') => ['/portal/client', 'Back to your account'],
        request()->is('portal', 'portal/*') => ['/portal', 'Back to your account'],
        default => ['/', 'Go to the home page'],
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }} · Hometown Workforce</title>
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="/favicon.ico">
    {{-- The site's face when it can be fetched; the local Inter below stands in when it cannot. --}}
    <link href="https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700|ibm-plex-mono:400,500&display=swap" rel="stylesheet">
    <link rel="preload" href="/fonts/Inter-Variable.woff2" as="font" type="font/woff2" crossorigin>
    @include('partials.theme-boot')
    <style>
        @font-face {
            font-family: 'Inter';
            src: url('/fonts/Inter-Variable.woff2') format('woff2-variations');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
        :root { --bg: #FAFAFA; --fg: #171717; --muted: #5C5C5C; --border: #E5E5E5; --card: #ffffff; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); color: var(--fg); font-family: 'IBM Plex Sans', ui-sans-serif, system-ui, -apple-system, sans-serif; -webkit-font-smoothing: antialiased; }
        header { height: 64px; display: flex; align-items: center; padding: 0 16px; max-width: 80rem; width: 100%; margin: 0 auto; }
        @media (min-width: 640px) { header { padding: 0 24px; } }
        @media (min-width: 1024px) { header { padding: 0 32px; } }
        /* The site header's logo: 40 px, 44 on a wide screen. */
        header img { height: 40px; width: auto; display: block; }
        @media (min-width: 1024px) { header img { height: 44px; } }
        main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 48px 16px 96px; }
        .box { max-width: 30rem; text-align: center; }
        .code { margin: 0; font-size: 12px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); }
        h1 { margin: 12px 0 0; font-size: 32px; line-height: 1.2; font-weight: 600; letter-spacing: -0.02em; }
        p.message { margin: 12px 0 0; font-size: 16px; line-height: 1.6; color: var(--muted); }
        .actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
        .actions a { display: inline-flex; align-items: center; justify-content: center; height: 40px; padding: 0 20px; border-radius: 999px; font-size: 14px; font-weight: 500; text-decoration: none; }
        /* On a phone the buttons stack at one width. */
        @media (max-width: 639px) { .actions { flex-direction: column; align-items: stretch; } }
        .primary { background: var(--fg); color: var(--bg); }
        .secondary { border: 1px solid var(--border); background: var(--card); color: var(--fg); }
        .actions a:focus-visible { outline: 2px solid var(--fg); outline-offset: 2px; }
    </style>
</head>
<body>
    <header>
        <a href="/" aria-label="Hometown Workforce home"><img class="on-light" src="/images/title-card.png" srcset="/images/title-card.png 480w, /images/title-card-3x.png 720w" sizes="260px" width="480" height="118" loading="lazy" alt="Hometown Workforce"></a>
    </header>
    <main>
        <div class="box">
            <p class="code">Error {{ $code }}</p>
            <h1>{{ $heading }}</h1>
            <p class="message">{{ $message }}</p>
            <div class="actions">
                <a class="primary" href="{{ $back[0] }}">{{ $back[1] }}</a>
                <a class="secondary" href="/help">Visit the help center</a>
            </div>
        </div>
    </main>
</body>
</html>
