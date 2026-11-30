@extends('emails.layouts.master')

@section('title', 'Message from the website')
@section('preheader', $senderName.' wrote through the contact page.')
@section('eyebrow', 'Contact page')

@section('body')
    <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">{{ $topic }}</h1>
    <p style="margin:0 0 12px;color:#475569;">From {{ $senderName }}, {{ $senderEmail }}. Reply to this email to answer them.</p>
    <p style="margin:0 0 16px;font-size:14px;color:#475569;">
        They weren’t signed in, so the address is only what they typed.
        {{ $accountUsesIt ? 'An account uses this address.' : 'No account uses this address.' }}
    </p>
    <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;white-space:pre-line;">{{ $body }}</div>
@endsection

@section('footer')
    Sent to the Hometown Workforce team from the contact page.
@endsection
