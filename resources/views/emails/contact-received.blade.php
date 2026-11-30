@extends('emails.layouts.master')

@section('title', 'We got your message')
@section('preheader', 'Your message reached our team. Here is a copy.')
@section('eyebrow', 'Contact')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">We got your message</h1>
    <p style="margin:0 0 12px;">Hi {{ $senderName }},</p>
    <p style="margin:0 0 12px;">It reached our team. We’ll answer in Support in your account and email you when we do. If you want to add something, reply to this email.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">If it’s about a job happening today, call us at {{ \App\Support\Contact::PHONE }}.</p>
@endsection

@section('details')
    <p class="small" style="margin:8px 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">What you sent</p>
    <p style="margin:0 0 6px;font-weight:600;color:#0f172a;">{{ $topic }}</p>
    <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;white-space:pre-line;color:#0f172a;">{{ $body }}</div>
@endsection

@section('footer')
    You’re getting this because you wrote to us through our website while signed in.
@endsection
