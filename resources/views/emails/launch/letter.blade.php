{{-- Jason's letter to the pros (7 Nov, "Email update"): his words, his black frame and logo. The rest is the Hometown
     palette (solid logo gold, ink, neutral greys; no cream or brown) and the parts the law asks for. The developers
     address may break after its slash, so a 320 px phone shows the letter at full size instead of shrinking it. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>Hometown Workforce</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600;700&family=IBM+Plex+Mono:wght@600&display=swap" rel="stylesheet">
<style>
  @media (max-width: 620px) {
    .pad { padding-left: 24px !important; padding-right: 24px !important; }
    .quote { font-size: 19px !important; }
    .rally { font-size: 23px !important; }
    .stack, .stack td { display: block !important; width: 100% !important; }
    .stack td + td { padding-top: 16px !important; }
    .meta td { display: block !important; width: 100% !important; text-align: left !important; }
    .meta td + td { padding-top: 4px !important; }
    .devbox { padding: 20px 18px 22px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#171717;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">You're one of the first 1,000 pros on Hometown Workforce. Thank you.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#171717;font-family:'IBM Plex Sans',Arial,Helvetica,sans-serif;color:#171717">
<tr><td align="center" style="padding:28px 12px 40px">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;border-collapse:collapse">

  <tr><td style="background:#000000;padding:0"><a href="{{ $site }}" style="text-decoration:none"><img src="{{ $logo }}" width="640" alt="Hometown Workforce" style="display:block;width:100%;max-width:640px;height:auto;border:0"></a></td></tr>
  <tr><td style="background:#E2B93B;height:6px;line-height:6px;font-size:0">&nbsp;</td></tr>

  <tr><td class="pad" style="padding:22px 48px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="meta"><tr>
      <td style="font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;font-weight:600;letter-spacing:1.6px;text-transform:uppercase;color:#525252">A letter to the first 1,000 pros</td>
      <td align="right" style="font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;font-weight:600;letter-spacing:1.6px;text-transform:uppercase;color:#525252">{{ $dated }}</td>
    </tr></table>
    <div style="border-bottom:1px solid #E5E5E5;margin-top:14px"></div>
  </td></tr>

  <tr><td class="pad" style="padding:32px 48px 8px;font-size:16px;line-height:1.75">
    <p style="margin:0 0 18px;font-size:20px;font-weight:600">Hi, {{ $firstName }}</p>
    <p style="margin:0 0 20px">My name is Jason VanZant, CEO of Hometown Workforce, and a contractor for 28 years.</p>
    <p style="margin:0 0 20px">Our dream isn't to build a billion-dollar corporation; it's to build millions (billions) of successful mom-and-pop businesses and redistribute wealth from the rich to the people actually doing the work.</p>
  </td></tr>

  <tr><td class="pad" style="padding:8px 48px 8px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
      <td width="6" style="background:#E2B93B;width:6px">&nbsp;</td>
      <td class="quote" style="padding:4px 0 4px 22px;font-size:21px;font-weight:700;line-height:1.5;color:#171717">First of all, thank you! You're not just one of the first 1,000 pros to sign up, you're the foundation of our small-business revolution… They want us to own nothing &amp; be happy, I say to hell with that B.S. So stop using your skills to make rich ppl richer!</td>
    </tr></table>
  </td></tr>

  <tr><td class="pad" style="padding:28px 48px 4px;font-size:16px;line-height:1.75">
    <p style="margin:0 0 20px">For generations, we built this country. We fixed what was broken and kept our communities alive. So why are we the ones struggling to put food on the table? Because these mega corps take 70% of the money we make in taxes and benefits we don't want. Like mandatory 401k and triple platinum insurance no 30 year old cares about.</p>
    <p style="margin:0 0 20px">@if ($codeOpensOn === null)That's why a friend and I launched Hometown Workforce, a FREE fully open-source smartphone and webapp that turns people's skills into businesses.@else That's why a friend and I launched Hometown Workforce, a FREE smartphone and webapp that turns people's skills into businesses, and it goes fully open-source on {{ $codeOpensOn }}.@endif It handles marketing, finds customers, creates estimates, manages your schedule; basically, it automates the chaos of being self-employed. Plus, it brings contractors together in a way never before seen with smart references. It's unites us into the first <strong>family</strong> of contractors and consumers all working to make each other successful.</p>
    <p style="margin:0 0 24px">Unfortunately, our head start won't last long. If we don't work together, the same tech conglomerates that already own everything (who are already trying to buy us out) will copy us and become the gatekeepers of everyone's business. No companies deserve that much control over people's businesses.</p>
    <div style="border-bottom:1px solid #E5E5E5"></div>
  </td></tr>

  <tr><td class="pad" style="padding:28px 48px 0;font-size:16px;line-height:1.75">
    <p style="margin:0 0 22px">@if ($codeOpensOn === null)That's why we made Hometown Workforce completely open-source and decentralized.@else That's why Hometown Workforce goes completely open-source and decentralized on {{ $codeOpensOn }}.@endif Download our free app @ <a href="{{ $site }}" style="color:#171717;font-weight:700;text-decoration:underline;text-decoration-color:#E2B93B;text-decoration-thickness:3px;text-underline-offset:3px">Myhomet.com</a>, @if ($codeOpensOn !== null)and from {{ $codeOpensOn }} @endif edit the code to make it yours or add suggestions to help us make it better. Or develop and sell a plugin that turns someone's obscure passion into a business, like mountain biking guide. There are thousands of trades that need special tools and plugins ppl would pay for…</p>
  </td></tr>

  <tr><td class="pad" style="padding:0 48px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#171717;border-radius:4px"><tr><td class="devbox" style="padding:24px 26px 26px">
      <p style="margin:0 0 6px;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;font-weight:600;letter-spacing:1.6px;text-transform:uppercase;color:#E2B93B">For developers</p>
      <p style="margin:0 0 20px;font-size:16px;line-height:1.75;color:#ffffff">Get started developing, <a href="{{ $developersUrl }}" style="color:#ffffff;text-decoration:underline;text-decoration-color:#E2B93B;text-decoration-thickness:2px">www.myhomet.com/&#8203;developers</a> or <a href="{{ $requestsUrl }}" style="color:#ffffff;text-decoration:underline;text-decoration-color:#E2B93B;text-decoration-thickness:2px">{{ $requestsLabel }}</a> to see what apps the community has requested.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" class="stack"><tr>
        <td style="padding-right:12px"><a href="{{ $developersUrl }}" style="display:inline-block;background:#E2B93B;color:#171717;font-weight:700;font-size:15px;text-decoration:none;padding:13px 22px;border-radius:4px">Start developing</a></td>
        <td><a href="{{ $requestsUrl }}" style="display:inline-block;border:2px solid #ffffff;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;padding:11px 20px;border-radius:4px">See what's requested</a></td>
      </tr></table>
    </td></tr></table>
  </td></tr>

  <tr><td class="pad" style="padding:36px 48px 8px">
    <p class="rally" style="margin:0;font-size:27px;font-weight:700;line-height:1.35;color:#171717"><span style="border-bottom:6px solid #E2B93B">Since the media and government won't support us, it’s all up to you!</span></p>
  </td></tr>

  <tr><td class="pad" style="padding:28px 48px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:2px solid #171717;border-radius:4px"><tr><td style="padding:0 24px 22px">
      <p style="margin:0 0 14px"><span style="display:inline-block;background:#E2B93B;color:#171717;font-family:'IBM Plex Mono',Menlo,monospace;font-weight:600;font-size:13px;letter-spacing:0.6px;padding:6px 10px;border-radius:0 0 4px 4px">#smallbizRev</span></p>
      <p style="margin:0;font-size:16px;line-height:1.75">Post <strong>#smallbizRev</strong> on social media with screenshots or vids of your favorite features from the app. Tell your contractor friends to join, and most importantly, we need enough consumers scheduling services off our website to make people's businesses viable @ <a href="{{ $site }}" style="color:#171717;font-weight:700;text-decoration:underline;text-decoration-color:#E2B93B;text-decoration-thickness:3px;text-underline-offset:3px">Myhomet.com</a></p>
    </td></tr></table>
  </td></tr>

  <tr><td class="pad" style="padding:32px 48px 0;font-size:16px;line-height:1.75">
    <p style="margin:0 0 16px">With the most sincere gratitude,</p>
    <p style="margin:0 0 14px;font-weight:700">The Hometown Workforce Executive Team,</p>
    <table role="presentation" cellpadding="0" cellspacing="0" class="stack"><tr>
      <td style="padding-right:40px;vertical-align:top"><p style="margin:0;font-weight:600">Jason VanZant</p><p style="margin:0;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#525252">CEO</p></td>
      <td style="vertical-align:top"><p style="margin:0;font-weight:600">Abraham Carreola</p><p style="margin:0;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#525252">CTO</p></td>
    </tr></table>
  </td></tr>

  <tr><td class="pad" style="padding:30px 48px 40px">
    <div style="border-top:1px solid #E5E5E5;padding-top:22px;font-size:15px;line-height:1.75;color:#404040">If you have an ideas, email me <a href="mailto:{{ $replyTo }}" style="color:#171717;font-weight:600;text-decoration:underline;text-decoration-color:#E2B93B;text-decoration-thickness:2px">{{ $replyTo }}</a> and let's brainstorm it. We truly want to help ppl make the money they deserve and I dont see any other startup on earth focused on this because the elite don't want it. So if you know of any other company that helps solo service pros become self-employed plz connect me with them so we can hopefully work together!</div>
  </td></tr>

  <tr><td style="background:#171717;padding:28px 24px;text-align:center;border-top:6px solid #E2B93B">
    <div style="font-size:18px;font-weight:700;letter-spacing:2px;color:#ffffff">HOMETOWN <span style="color:#E2B93B">WORKFORCE</span></div>
    <p style="margin:14px 0 0;font-size:12px;line-height:1.7;color:#A3A3A3">{{ $address }}<br>You're getting this because you have a pro account on Hometown Workforce. <a href="{{ $stopUrl }}" style="color:#ffffff;text-decoration:underline">Stop these emails</a>.</p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
