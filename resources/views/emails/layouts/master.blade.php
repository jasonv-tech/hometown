{{-- ===================================================================
   Hometown Workforce — shared email layout (2026)
   --------------------------------------------------------------------
   Conventions:
     • Always provide a subject (set via the Mailable Envelope, not here).
     • Always set @section('preheader') with one short sentence — Gmail/
       Apple Mail show it next to the subject in the inbox.
     • Always set @section('lang') with the recipient's lang code so
       Gmail's auto-translate doesn't pick the wrong language.
     • Body content goes in @section('body'). Optional CTA via
       @section('cta_label') + @section('cta_url') OR full custom CTA in
       @section('body'); the helper just renders a styled button when
       both label and url are set.
     • Optional banner (e.g. "Missing contact info") via @section('alert').
   --------------------------------------------------------------------
   Layout is fluid up to 600px, gracefully readable down to 320px.
   Dark-mode CSS via prefers-color-scheme — major clients honor it
   (Apple Mail, Outlook 2024+, iOS 13+, Android Gmail).
=================================================================== --}}
<!DOCTYPE html>
<html lang="@yield('lang', 'en')" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>@yield('title', 'Hometown Workforce')</title>
    <style>
        /* Reset */
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }

        /* Base */
        body, .email-body { background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; color: #0f172a; }
        .email-container { background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; }
        a { color: #171717; text-decoration: none; }
        h1, h2, h3 { margin: 0; line-height: 1.25; color: #0f172a; }
        p { margin: 0 0 12px; line-height: 1.6; color: #1e293b; }
        .muted { color: #475569; font-size: 14px; }
        .small { font-size: 12px; color: #64748b; }
        .preheader { display: none !important; visibility: hidden; mso-hide: all; font-size: 1px; line-height: 1px; max-height: 0; max-width: 0; opacity: 0; overflow: hidden; }

        .btn {
            background: #e2b93b;
            color: #171717 !important;
            display: inline-block;
            padding: 14px 28px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
            mso-padding-alt: 0;
        }
        .btn-secondary { background: transparent; color: #171717 !important; border: 1.5px solid #171717; }

        .alert-warning { background: #f5f5f5; border: 1px solid #e5e5e5; color: #c2410c; padding: 12px 14px; border-radius: 10px; font-size: 13px; }
        .alert-danger  { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 14px; border-radius: 10px; font-size: 13px; }
        .alert-info    { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 12px 14px; border-radius: 10px; font-size: 13px; }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 14px; border-radius: 10px; font-size: 13px; }

        .row { width: 100%; }
        .row td { padding: 8px 0; }
        .row .label { color: #64748b; font-size: 13px; }
        .row .value { color: #0f172a; font-weight: 600; font-size: 14px; text-align: right; }

        /* Mobile */
        @media only screen and (max-width: 600px) {
            .email-wrap { padding: 16px 8px !important; }
            .email-container { border-radius: 14px !important; }
            .padded { padding: 20px !important; }
            .padded-tight { padding: 16px !important; }
            h1 { font-size: 22px !important; }
            h2 { font-size: 18px !important; }
            .btn { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
        }

        /* Dark mode */
        @media (prefers-color-scheme: dark) {
            body, .email-body { background-color: #0b1220 !important; color: #e2e8f0 !important; }
            .email-container { background-color: #0f172a !important; border-color: #1e293b !important; }
            h1, h2, h3 { color: #f8fafc !important; }
            p { color: #cbd5e1 !important; }
            .muted { color: #94a3b8 !important; }
            .small { color: #94a3b8 !important; }
            a { color: #e2b93b !important; }
            /* The wordmark's indigo read 2.8:1 on the dark card. */
            .brand { color: #a5b4fc !important; }
            .btn { background: #e2b93b !important; }
            .btn-secondary { color: #a5b4fc !important; border-color: #a5b4fc !important; }
            .alert-warning { background: #422006 !important; border-color: #c2410c !important; color: #e5e5e5 !important; }
            .alert-danger  { background: #450a0a !important; border-color: #7f1d1d !important; color: #fecaca !important; }
            .alert-info    { background: #172554 !important; border-color: #1e3a8a !important; color: #bfdbfe !important; }
            .alert-success { background: #064e3b !important; border-color: #047857 !important; color: #a7f3d0 !important; }
            .row .label { color: #94a3b8 !important; }
            .row .value { color: #f8fafc !important; }
            .footer { background: #0b1220 !important; border-color: #1e293b !important; color: #94a3b8 !important; }
        }
    </style>
</head>
<body class="email-body">
    {{-- Preheader: shown by Gmail / Apple Mail next to the subject. --}}
    <div class="preheader">@yield('preheader')</div>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" class="email-wrap" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="max-width:600px;width:100%;" class="email-container">
                    {{-- Brand header --}}
                    <tr>
                        <td class="padded" style="padding:24px 32px 0;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td>
                                        <a href="{{ url('/') }}" style="text-decoration:none;">
                                            <span class="brand" style="font-size:18px;font-weight:700;color:#171717;letter-spacing:-0.01em;">Hometown Workforce</span>
                                        </a>
                                    </td>
                                    @hasSection('eyebrow')
                                    <td align="right">
                                        <span style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1.2px;color:#64748b;">@yield('eyebrow')</span>
                                    </td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Optional banner --}}
                    @hasSection('alert')
                    <tr>
                        <td class="padded" style="padding:16px 32px 0;">
                            {{ \App\Support\EmailText::keepTogether($__env->yieldContent('alert')) }}
                        </td>
                    </tr>
                    @endif

                    {{-- Body content --}}
                    <tr>
                        <td class="padded" style="padding:24px 32px 28px;">
                            {{ \App\Support\EmailText::keepTogether($__env->yieldContent('body')) }}

                            @hasSection('cta_url')
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-top:20px;">
                                <tr>
                                    <td align="left">
                                        <a href="@yield('cta_url')" class="btn">@yield('cta_label', 'Open')</a>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            {{-- A personal sign-off, after the button. --}}
                            @hasSection('signoff')
                                @yield('signoff')
                            @endif
                        </td>
                    </tr>

                    {{-- Optional secondary section (details, items, etc.) --}}
                    @hasSection('details')
                    <tr>
                        <td class="padded" style="padding:0 32px 24px;">
                            {{ \App\Support\EmailText::keepTogether($__env->yieldContent('details')) }}
                        </td>
                    </tr>
                    @endif

                    {{-- Footer --}}
                    <tr>
                        <td class="padded footer" style="padding:20px 32px;background:#f8fafc;border-top:1px solid #e2e8f0;color:#64748b;">
                            <p class="small" style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
                                @hasSection('footer')
                                    @yield('footer')
                                @else
                                    You’re getting this because you have an account on Hometown Workforce. <a href="{{ url('/portal/account?focus=notifications') }}" style="color:#171717;">Update your preferences</a>.
                                @endif
                            </p>
                        </td>
                    </tr>
                </table>
                <p class="small" style="margin:16px 0 0;font-size:11px;color:#475569;">© {{ date('Y') }} Hometown Workforce</p>
            </td>
        </tr>
    </table>
</body>
</html>
