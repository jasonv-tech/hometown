@extends('web.layouts.site')

@section('title', 'Community Guidelines')
@section('description', 'What is and is not allowed in posts, profiles, reviews and messages on Hometown Workforce.')

@section('content')
<article class="site-doc">
    <p class="site-doc-eyebrow">Legal</p>
    <h1>Community Guidelines</h1>
    <p class="site-doc-lede">Last updated: June 10, 2026</p>

    <p>The Hometown Workforce feed exists so local pros can show real work and neighbors can find someone they trust. These guidelines, set by <strong>Hometown Workforce LLC</strong>, keep it useful and safe. They apply to every post, photo, comment, review, and chat message on the Service.</p>

    <h2>Share real work</h2>
    <ul>
      <li>Post jobs you (or your company) actually performed; before/after photos should be yours.</li>
      <li>Pricing shown on posts should reflect what the job genuinely cost.</li>
      <li>No stolen photos, stock images presented as your work, or digitally fabricated "results".</li>
    </ul>

    <h2>Be respectful</h2>
    <ul>
      <li>No harassment, hate speech, threats, or personal attacks.</li>
      <li>Disagree about workmanship without targeting the person.</li>
      <li>Respect customer privacy: get permission before posting photos that identify a home's owner or interior details.</li>
    </ul>

    <h2>Keep it relevant and honest</h2>
    <ul>
      <li>No spam, pyramid schemes, or repeated self-promotion outside your own work posts.</li>
      <li>No misleading claims about licensing, insurance, or certifications.</li>
      <li>Reviews and ratings must reflect genuine experiences.</li>
    </ul>

    <h2>Stay safe and legal</h2>
    <ul>
      <li>No content that promotes illegal activity or unsafe work practices.</li>
      <li>No adult content, graphic violence, or sale of regulated goods.</li>
      <li>Keep payments and scheduling inside the platform protections where offered.</li>
    </ul>

    <h2>Reporting and enforcement</h2>
    <p>Every post and profile has report and block options. Reports are reviewed within 24 hours. Depending on severity, we remove content, restrict features, or suspend accounts (permanently for serious or repeated violations). To appeal a decision, contact <a href="mailto:{{ config('mail.support_address') }}">{{ config('mail.support_address') }}</a>.</p>

    <p>These guidelines complement our <a href="/terms-of-service">Terms of Service</a> and <a href="/privacy-policy">Privacy Policy</a>.</p>
</article>
@endsection
