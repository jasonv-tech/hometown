@extends('web.layouts.site')

@section('title', 'Support')
@section('description', 'Get help with your Hometown Workforce account, a booking or setting up as a pro.')

@section('content')
<div class="site-doc">
    <p class="site-doc-eyebrow">Support</p>
    <h1>How can we help?</h1>
    <p class="site-doc-lede">Write to us about your account, a booking, getting set up as a pro or anything that isn't working. A person on our team will answer.</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="mailto:{{ config('mail.support_address') }}" class="group block rounded-xl border border-border bg-card p-5 no-underline transition-colors hover:border-foreground/30">
            <span class="block text-sm font-semibold text-foreground">Email us</span>
            <span class="mt-1 block break-all text-sm text-muted-foreground group-hover:text-foreground">{{ config('mail.support_address') }}</span>
        </a>
        <a href="/help" class="group block rounded-xl border border-border bg-card p-5 no-underline transition-colors hover:border-foreground/30">
            <span class="block text-sm font-semibold text-foreground">Help center</span>
            <span class="mt-1 block text-sm text-muted-foreground group-hover:text-foreground">Answers to the questions we get most.</span>
        </a>
    </div>

    <p>Already have an account? <a href="/portal/support">Open a ticket from your portal</a>, and we'll reply there.</p>

    <h2>Mailing address</h2>
    <p>Hometown Workforce LLC<br>296 Beauvoir Rd<br>Biloxi, MS 39531</p>
</div>
@endsection
