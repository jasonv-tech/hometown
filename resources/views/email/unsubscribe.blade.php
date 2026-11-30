<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $done ? 'Unsubscribed' : 'Unsubscribe' }} · Hometown Workforce</title>
    <link rel="icon" href="/favicon.ico">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700|ibm-plex-mono:400,500&display=swap" rel="stylesheet">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <style>
        @font-face {
            font-family: 'Inter';
            src: url('/fonts/Inter-Variable.woff2') format('woff2-variations');
            font-weight: 100 900;
            font-display: swap;
        }
        :root {
            color-scheme: light;
            --bg: #fafafa; --card: #ffffff; --border: #e5e5e5;
            --text: #171717; --muted: #525252; --faint: #737373;
            --primary: #e2b93b; --primary-hover: #cfa52b; --link: #171717; --done: #15803d;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px 16px;
            font-family: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
            background: var(--bg); color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        main {
            width: 100%; max-width: 440px; padding: 32px;
            background: var(--card); border: 1px solid var(--border); border-radius: 12px;
            box-shadow: 0 1px 2px rgba(23, 23, 23, 0.04);
        }
        /* The site's title card, as the error pages show it. */
        .brand { margin-bottom: 28px; }
        .brand img { height: 36px; width: auto; display: block; }
        h1 { font-size: 22px; line-height: 1.3; font-weight: 650; letter-spacing: -0.01em; margin: 0 0 12px; }
        p { margin: 0 0 20px; font-size: 15px; line-height: 1.55; color: var(--muted); }
        .email { color: var(--text); font-weight: 500; }
        button {
            width: 100%; height: 44px; border: 0; border-radius: 8px; cursor: pointer;
            background: var(--primary); color: #171717; font: inherit; font-size: 15px; font-weight: 600;
        }
        button:hover { background: var(--primary-hover); }
        button:focus-visible { outline: 3px solid color-mix(in srgb, var(--primary) 35%, transparent); outline-offset: 2px; }
        .note { margin: 16px 0 0; font-size: 13px; color: var(--faint); text-align: center; }
        .check {
            width: 40px; height: 40px; margin-bottom: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: color-mix(in srgb, var(--done) 12%, transparent); color: var(--done);
        }
        a { color: var(--link); font-weight: 500; text-decoration: none; }
        a:hover { text-decoration: underline; }
        @media (max-width: 480px) { main { padding: 24px; } }
    </style>
</head>
<body>
    <main>
        <div class="brand">
            <img class="on-light" src="/images/title-card.png" srcset="/images/title-card.png 480w, /images/title-card-3x.png 720w" sizes="150px" width="480" height="118" alt="Hometown Workforce">
        </div>

        @if ($done)
            <div class="check" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M4.5 10.5l3.5 3.5 7.5-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h1>You're unsubscribed</h1>
            <p>{{ $doneText ?? (($business ?? 'This business')." won't send you marketing emails through Hometown Workforce anymore. Messages about your own appointments and invoices still arrive.") }}</p>
            <a href="/">Go to Hometown Workforce</a>
        @else
            <h1>Unsubscribe from {{ $business ? $business."'s" : 'these' }} emails?</h1>
            @if ($email !== '')
                <p>We'll stop sending marketing emails to <span class="email">{{ $email }}</span>. Messages about your own appointments and invoices will still arrive.</p>
            @else
                <p>We'll stop sending you marketing emails. Messages about your own appointments and invoices will still arrive.</p>
            @endif
            <form method="POST" action="{{ $action ?? route('email.unsubscribe.confirm', $token) }}">
                <button type="submit">Unsubscribe</button>
            </form>
            <p class="note">Changed your mind? Just close this page.</p>
        @endif
    </main>
</body>
</html>
