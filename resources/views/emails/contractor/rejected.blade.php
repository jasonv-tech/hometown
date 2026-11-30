@extends('emails.layouts.master')

@section('title', 'Not verified yet')
@section('preheader', 'Upload new documents from your verification page to try again.')
@section('lang', $user->language ?? 'en')
@section('eyebrow', 'Verification')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Hi {{ $userName }},</h1>
    <p>We couldn’t verify your business this time. Your account stays active, so you can still schedule your own jobs and keep your customers in the portal.</p>

    @if (! empty($reason))
        <div class="alert-warning" style="margin-top:8px;">
            <strong>Reason:</strong> {{ $reason }}
        </div>
    @endif

    <p style="margin-top:16px;">When you’re ready, upload new documents from the verification page and our team will review them again.</p>

    <p class="small" style="margin-top:16px;color:#64748b;">Questions? Reply to this email and someone on our team will answer.</p>
@endsection

@section('cta_label', 'Update verification documents')
@section('cta_url', url('/portal/contractor/verification'))
