<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Hometown Workforce</title>
    <link rel="icon" type="image/png" href="/favicon.ico">
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css'])
    @php($cspNonce = request()->attributes->get('csp_nonce'))
    <style>
        body { background: var(--background); margin: 0; }
        /* Starts where the sign-in and sign-up pages start, so the logo stays put between them. */
        .wrap { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; padding: 3.5rem 1rem 3rem; box-sizing: border-box; }
        .brand { display: block; margin: 0 auto 1.5rem; }
        .brand img { display: block; height: 3.5rem; width: auto; }
        @media (min-width: 768px) { .brand img { height: 4rem; } }
        .brand img.on-dark, :root.dark .brand img.on-light { display: none; }
        :root.dark .brand img.on-dark { display: block; }
        @media (min-width: 768px) { .brand img { height: 4rem; } }
        /* The sign-in page's measures: a 24rem card, 0.75rem corners, a hairline shadow. */
        .card { max-width: 24rem; width: 100%; box-sizing: border-box; text-align: center; padding: 1.5rem; border-radius: 0.75rem; background: var(--card); border: 1px solid var(--border); box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .wrap > main { display: flex; flex-direction: column; align-items: center; width: 100%; }
        .heading { max-width: 24rem; width: 100%; text-align: center; margin: 0 0 1.25rem; }
        .heading h1 { margin: 0; }
        .heading p.lead { margin: 0.35rem 0 0; }
        .icon { width: 4.5rem; height: 4.5rem; margin: 0 auto 1.25rem; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; }
        .icon.ok { background: rgba(16,185,129,0.15); color: #10b981; }
        .icon.warn { background: rgba(245,158,11,0.18); color: #f59e0b; }
        .icon.err { background: rgba(239,68,68,0.15); color: #ef4444; }
        .icon.neutral { background: var(--muted); color: var(--foreground); }
        .small a.tap { display: inline-block; padding: 12px 0; }
        .icon svg { width: 2.25rem; height: 2.25rem; }
        h1 { color: var(--foreground); margin: 0 0 0.5rem; font-size: 1.5rem; font-weight: 600; letter-spacing: -0.01em; text-wrap: balance; }
        p.lead { color: var(--muted-foreground); margin: 0 0 1.5rem; font-size: 0.95rem; line-height: 1.55; }
        .btn { display: inline-block; padding: 0.625rem 1.25rem; border-radius: 0.5rem; font-weight: 600; text-decoration: none; font-size: 0.875rem; }
        .btn.primary { background: var(--primary); color: var(--primary-foreground); }
        .btn.ghost { background: transparent; color: var(--foreground); border: 1px solid var(--border); margin-left: 0.5rem; }
        .resend-form { margin-top: 1rem; }
        .small { font-size: 0.8rem; color: var(--muted-foreground); margin-top: 1rem; }
        .alert { padding: 0.75rem 1rem; border-radius: 0.5rem; font-size: 0.875rem; margin-top: 0.75rem; }
        .alert.ok { background: rgba(16,185,129,0.12); color: #047857; border: 1px solid rgba(16,185,129,0.25); }
        .alert.err { background: rgba(239,68,68,0.12); color: #b91c1c; border: 1px solid rgba(239,68,68,0.25); }
        .dark .alert.ok { color: #6ee7b7; }
        .dark .alert.err { color: #fca5a5; }
        /* Links as on the sign-in page: the brand color, no underline until hovered. */
        .small a { color: var(--primary); font-weight: 500; text-decoration: none; }
        .small a:hover { text-decoration: underline; text-underline-offset: 2px; }
        form.stack { text-align: left; margin-top: 0.25rem; }
        /* Weights as on the sign-in page: 500 for labels and links. */
        form.stack label { display: block; font-size: 0.875rem; font-weight: 500; color: var(--foreground); margin: 0 0 0.4rem; }
        /* The sign-in page's controls: 42 px fields, a 40 px button. */
        form.stack input { display: block; width: 100%; box-sizing: border-box; height: 42px; padding: 0 0.75rem; margin: 0 0 1rem; border-radius: 0.5rem; border: 1px solid var(--border); background: var(--muted); color: var(--foreground); font-size: 1rem; }
        /* A field with its icon, as on the sign-in page. */
        form.stack .field { position: relative; }
        form.stack .field svg { position: absolute; left: 0.75rem; top: 21px; transform: translateY(-50%); width: 1rem; height: 1rem; color: var(--muted-foreground); pointer-events: none; }
        form.stack .field input { padding-left: 2.5rem; }
        .alert + form.stack { margin-top: 1.5rem; }
        form.stack input:focus { outline: 2px solid var(--primary); outline-offset: 1px; }
        form.stack input[aria-invalid="true"] { border-color: #b91c1c; }
        .dark form.stack input[aria-invalid="true"] { border-color: #fca5a5; }
        form.stack .btn { display: block; width: 100%; height: 40px; padding: 0 1.25rem; border: 0; cursor: pointer; font-family: inherit; }
        .field-error { color: #b91c1c; font-size: 0.85rem; margin: -0.6rem 0 1rem; }
        .dark .field-error { color: #fca5a5; }
    </style>
</head>
<body>
    <div class="wrap">
        {{-- The dark-letter logo disappears on the dark theme; each theme gets its own. --}}
        <a href="{{ url('/') }}" class="brand"><img class="on-light" src="/images/title-card.png" srcset="/images/title-card.png 480w, /images/title-card-3x.png 720w" sizes="(min-width: 768px) 260px, 228px" alt="Hometown Workforce" width="480" height="118"><img class="on-dark" src="/images/title-card-dark.png" srcset="/images/title-card-dark.png 480w, /images/title-card-dark-3x.png 720w" sizes="(min-width: 768px) 260px, 228px" alt="Hometown Workforce" width="480" height="118"></a>
        {{-- A form page names itself above the card, as the sign-in page does; a status page keeps its icon and title inside.
             Both are the page's main content, so the title is inside <main>. --}}
        <main>
            @hasSection('heading')
                <div class="heading">@yield('heading')</div>
            @endif
            <div class="card">
                @yield('content')

                <p class="small">Questions? Email <a href="mailto:{{ config('mail.support_address') }}">{{ config('mail.support_address') }}</a></p>
            </div>
        </main>
    </div>
</body>
</html>
