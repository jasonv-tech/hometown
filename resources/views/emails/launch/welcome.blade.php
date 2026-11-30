{{-- The welcome email (4 Nov draft to Jason), in the same frame as his letter. Texting and Homie lead, as he asked on
     7 Nov; they are marked as Workforce rather than called free. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>Welcome to Hometown Workforce</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600;700&family=IBM+Plex+Mono:wght@600&display=swap" rel="stylesheet">
<style>
  @media (max-width: 620px) {
    .pad { padding-left: 24px !important; padding-right: 24px !important; }
    .title { font-size: 25px !important; }
    .row td { display: block !important; width: 100% !important; }
    .row td + td { padding-top: 4px !important; }
    .row .label { border-bottom: 0 !important; padding-bottom: 0 !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#171717;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">Your texts, Homie and every job in one place. Here's what you have on your side.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#171717;font-family:'IBM Plex Sans',Arial,Helvetica,sans-serif;color:#171717">
<tr><td align="center" style="padding:28px 12px 40px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-collapse:collapse">

  <tr><td style="background:#000000;padding:0"><a href="{{ $site }}" style="text-decoration:none"><img src="{{ $logo }}" width="600" alt="Hometown Workforce" style="display:block;width:100%;max-width:600px;height:auto;border:0"></a></td></tr>
  <tr><td style="background:#E2B93B;height:6px;line-height:6px;font-size:0">&nbsp;</td></tr>

  <tr><td class="pad" style="padding:30px 44px 4px">
    <p style="margin:0 0 14px;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;font-weight:600;letter-spacing:1.6px;text-transform:uppercase;color:#525252">Welcome</p>
    <h1 class="title" style="margin:0 0 14px;font-size:29px;line-height:1.2;font-weight:700;color:#171717">Welcome to Hometown Workforce, {{ $firstName }}.</h1>
    <p style="margin:0 0 22px;font-size:16px;line-height:1.7;color:#262626">I’m Jason, the founder, and a contractor for 28 years. I started Hometown Workforce for one-person businesses, and I’m glad you’re part of it. Here’s what you have on your side.</p>
  </td></tr>

  <tr><td class="pad" style="padding:0 44px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:2px solid #171717">
      @foreach ([
          ['Your texts', 'Text customers from your business number in the app, with each conversation kept next to the job.', true],
          ['Homie', 'Paste or forward a customer’s message and Homie pulls out the address, prices the work and finds a time you have open. Or let Homie answer your customers and book the job.', true],
          ['Your work', 'Customers, quotes, invoices and your schedule, together in one place.', false],
          ['Room to grow', 'We approve at most two pros per trade in each area.', false],
          ['Other pros', 'Pass the jobs you can’t take to pros you trust.', false],
          ['No lead fees', 'No ads, and no cut of your jobs.', false],
      ] as [$label, $text, $workforce])
      <tr class="row">
        <td class="label" width="150" valign="top" style="width:150px;padding:16px 16px 16px 0;border-bottom:1px solid #E5E5E5;font-size:15px;font-weight:700;line-height:1.5">
          {{ $label }}
          @if ($workforce)
            <br><span style="display:inline-block;margin-top:6px;border:1.5px solid #171717;border-radius:3px;padding:1px 6px;font-family:'IBM Plex Mono',Menlo,monospace;font-size:10px;font-weight:600;letter-spacing:1.2px;text-transform:uppercase">Workforce</span>
          @endif
        </td>
        <td valign="top" style="padding:16px 0;border-bottom:1px solid #E5E5E5;font-size:15px;line-height:1.65;color:#262626">{{ $text }}</td>
      </tr>
      @endforeach
    </table>
  </td></tr>

  <tr><td class="pad" style="padding:26px 44px 0;font-size:16px;line-height:1.7;color:#262626">
    <p style="margin:0">If something doesn’t work the way you need, or you have an idea, reply to this email. It comes straight to me.</p>
  </td></tr>

  <tr><td class="pad" style="padding:24px 44px 0">
    <a href="{{ $dashboardUrl }}" style="display:inline-block;background:#E2B93B;color:#171717;font-weight:700;font-size:15px;text-decoration:none;padding:14px 26px;border-radius:4px">Open your dashboard</a>
  </td></tr>

  <tr><td class="pad" style="padding:28px 44px 36px">
    <p style="margin:0;font-size:16px;font-weight:600">Jason</p>
    <p style="margin:2px 0 0;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#525252">Founder, Hometown Workforce</p>
  </td></tr>

  <tr><td style="background:#171717;padding:26px 24px;text-align:center;border-top:6px solid #E2B93B">
    <div style="font-size:16px;font-weight:700;letter-spacing:2px;color:#ffffff">HOMETOWN <span style="color:#E2B93B">WORKFORCE</span></div>
    <p style="margin:12px 0 0;font-size:12px;line-height:1.7;color:#A3A3A3">{{ $address }}<br>You’re getting this because you have a pro account on Hometown Workforce. <a href="{{ $stopUrl }}" style="color:#ffffff;text-decoration:underline">Stop these emails</a>.</p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
