@extends('emails.layouts.master')

@section('title', 'We answered your request')
@section('preheader', 'Our team answered your request about '.$topic.'.')
@section('eyebrow', 'Support')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">We answered your request</h1>
    <p style="margin:0 0 12px;">Hi {{ $firstName }},</p>
    <p style="margin:0 0 12px;">Our team answered your request about <strong>{{ $topic }}</strong>. Answer in Support in your account, or reply to this email.</p>
@endsection

@section('details')
    <p class="small" style="margin:8px 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Our answer</p>
    <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;white-space:pre-line;color:#0f172a;">{{ $body }}</div>
@endsection

@section('cta_label', 'Open Support')
@section('cta_url', $supportUrl)
