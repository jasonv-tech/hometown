@extends('emails.layouts.master')

@section('title', 'About your appointment')
@section('preheader', 'What happened, and how to book again.')
@section('eyebrow', 'A note from Hometown Workforce')

@section('body')
    <h1 style="margin:0 0 16px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Hi {{ $firstName }},</h1>

    <p style="margin:0 0 14px;">
        I’m reaching out personally because something on our end went wrong with the booking you started earlier this week
        @if($attemptedTime)
            for <strong>{{ $attemptedTime }}</strong>@if($serviceLabel) ({{ $serviceLabel }})@endif.
        @else
            for the service you requested.
        @endif
    </p>

    <p style="margin:0 0 14px;">
        You went through the chat and confirmed a time, but a problem in our system kept the appointment from reaching a pro’s calendar. That’s on us, and I’m sorry.
    </p>

    <p style="margin:0 0 14px;">
        It’s fixed now. If you’d still like the service, sign in and book again in a couple of clicks. Your account, address and conversation are still there.
    </p>

    <p style="margin:0 0 0;">
        Thank you for your patience. If anything else feels off, reply to this email and a real person on our team will read it.
    </p>
@endsection

@section('cta_label', 'Sign in and rebook')
@section('cta_url', url('/login'))

@section('signoff')
    <p style="margin:24px 0 4px;">Jason</p>
    <p class="small" style="margin:0;color:#64748b;">Founder, Hometown Workforce</p>
@endsection
