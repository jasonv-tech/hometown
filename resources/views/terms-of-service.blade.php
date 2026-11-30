@extends('web.layouts.site')

@section('title', 'Terms of Service')
@section('description', 'The terms that govern the use of the Hometown Workforce website, apps and services.')

@section('content')
<article class="site-doc">
    <p class="site-doc-eyebrow">Legal</p>
    <h1>Terms of Service</h1>
    <p class="site-doc-lede">Last updated: June 10, 2026</p>

    <p>These Terms of Service ("Terms") govern your use of the Hometown Workforce website, mobile applications, and related services (together, the "Service"), operated by <strong>Hometown Workforce LLC</strong>, 296 Beauvoir Rd, Biloxi, MS 39531 ("Hometown Workforce", "we", "us"). By creating an account or using the Service you agree to these Terms.</p>

    <h2>1. What the Service is</h2>
    <p>Hometown Workforce connects homeowners with independent local service professionals ("Contractors") and provides tools for Contractors to run their business, helping them describe, estimate, schedule, and coordinate work. Contractors are independent businesses, not employees or agents of Hometown Workforce LLC. Any service agreement for home work is formed directly between the homeowner and the Contractor.</p>

    <h2>2. Accounts</h2>
    <p>You must be at least 18 years old. You are responsible for your account credentials and for the accuracy of the information you provide. You may use parts of the app without an account; data created on your device is migrated to your account when you sign up.</p>

    <h2>3. Subscriptions and billing</h2>
    <ul>
      <li>Paid plans are billed through the Apple App Store or Google Play as auto-renewing subscriptions.</li>
      <li>Your subscription renews automatically unless cancelled at least 24 hours before the end of the current period, through your store account settings.</li>
      <li>Prices are shown in the app before purchase. Trials, when offered, convert to a paid subscription unless cancelled before the trial ends.</li>
      <li>Refunds are handled by the respective store under its policies.</li>
    </ul>

    <h2>4. Estimates</h2>
    <p>Estimates, plans, and suggested messages are assistance tools, not binding quotes or professional advice. Final pricing, scope, and scheduling must be confirmed between homeowner and Contractor.</p>

    <h2>5. User content</h2>
    <p>You retain ownership of the photos, posts, reviews, and messages you submit, and grant Hometown Workforce LLC a non-exclusive, worldwide, royalty-free license to host and display that content as needed to operate the Service. You must have the right to share what you post. We may remove content that violates these Terms or our <a href="/community-guidelines">Community Guidelines</a>, and may suspend accounts for repeated or serious violations.</p>

    <h2>6. Acceptable use</h2>
    <p>You agree not to misuse the Service: no unlawful activity, harassment, spam, scraping, reverse engineering, circumventing fees, or misrepresenting your identity, licensing, or insurance status.</p>

    <h2>7. Disclaimers</h2>
    <p>The Service is provided "as is" without warranties of any kind. Hometown Workforce LLC does not guarantee the quality, safety, legality, or licensing of Contractors or of work performed, and is not a party to agreements between homeowners and Contractors. Verify credentials and insurance where your project requires them.</p>

    <h2>8. Limitation of liability</h2>
    <p>To the maximum extent permitted by law, Hometown Workforce LLC's total liability arising out of the Service is limited to the amounts you paid us in the twelve months before the claim. We are not liable for indirect, incidental, or consequential damages, or for disputes between homeowners and Contractors.</p>

    <h2>9. Termination</h2>
    <p>You may stop using the Service or delete your account at any time (Settings, or <a href="/account-deletion">account deletion</a>). We may suspend or terminate accounts that violate these Terms.</p>

    <h2>10. Changes</h2>
    <p>We may update these Terms; material changes will be announced in the app or by email. Continued use after changes take effect constitutes acceptance.</p>

    <h2>11. Governing law</h2>
    <p>These Terms are governed by the laws of the State of Mississippi, USA, without regard to conflict-of-law rules.</p>

    <h2>12. Contact</h2>
    <p><strong>Hometown Workforce LLC</strong><br>296 Beauvoir Rd, Biloxi, MS 39531<br>
    <a href="mailto:legal@hometownworkforce.com">legal@hometownworkforce.com</a><br>
    <a href="mailto:{{ config('mail.support_address') }}">{{ config('mail.support_address') }}</a></p>
</article>
@endsection
