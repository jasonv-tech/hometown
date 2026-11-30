<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Hometown Workforce</title>
    <style>
        :root { color-scheme: light dark; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center;
            justify-content: center; text-align: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #FAFAFA; color: #09090B;
        }
        @media (prefers-color-scheme: dark) {
            body { background: #0A0A0B; color: #FAFAFA; }
        }
        main { padding: 32px 24px; max-width: 420px; }
        img.logo { height: 56px; width: auto; margin-bottom: 24px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { margin: 0 0 28px; opacity: .7; line-height: 1.5; }
        a.open {
            display: inline-block; background: #06AEB8; color: #fff;
            text-decoration: none; font-weight: 600; padding: 14px 32px;
            border-radius: 999px; margin-bottom: 28px;
        }
        .stores { display: flex; gap: 12px; justify-content: center; }
        .stores img { height: 44px; width: auto; }
    </style>
</head>
<body>
<main>
    <picture>
        <source srcset="/images/title-card-dark.png 480w, /images/title-card-dark-3x.png 720w" sizes="260px" media="(prefers-color-scheme: dark)">
        <img class="logo" src="/images/title-card.png" srcset="/images/title-card.png 480w, /images/title-card-3x.png 720w" sizes="260px" width="480" height="118" alt="Hometown Workforce">
    </picture>
    <h1>{{ __('Open this in the app') }}</h1>
    <p>{{ __('This link works best in the Hometown Workforce app. Open it there, or get the app below.') }}</p>
    <a class="open" id="open-app" href="{{ $appUri }}">{{ __('Open the app') }}</a>
    <div class="stores">
        <a href="https://apps.apple.com/us/app/hometown-workforce/id6752311448">
            <img src="/images/appstore.png" alt="Download on the App Store">
        </a>
        <a href="https://play.google.com/store/apps/details?id=com.hometown.wfskills">
            <img src="/images/gplay.png" alt="Get it on Google Play">
        </a>
    </div>
</main>
@php($scriptNonce = request()->attributes->get('csp_nonce'))
<script @if($scriptNonce) nonce="{{ $scriptNonce }}" @endif>
    // If the app is installed but the OS didn't intercept the universal
    // link (e.g. opened from another in-app browser), try the scheme once.
    setTimeout(function () {
        window.location.href = @json($appUri);
    }, 60);
</script>
</body>
</html>
