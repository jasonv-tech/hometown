@extends('emails.layouts.master')

@section('title', $title)
{{-- A customer known only by a number is named by it, so the preheader gives it once. --}}
@section('preheader', "Texts to {$who} are off. ".($phone && $phone !== $who ? "Call them at {$phone}." : 'Call them instead.'))
@section('eyebrow', 'Texts off')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $title }}</h1>
    <p style="margin:0 0 12px;">Hi {{ $receiverName }},</p>
    <p style="margin:0 0 12px;">{{ $lead }}</p>
    <p style="margin:0;">{{ $about }}</p>
@endsection

@section('details')
    @if($name || $phone || $job)
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
            <tr>
                <td style="padding:10px 0;">
                    <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Customer</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                        @if($name)
                            <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Name</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $name }}</td></tr>
                        @endif
                        @if($phone)
                            <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Phone</td><td style="padding:3px 0;font-weight:600;text-align:right;white-space:nowrap;"><a href="tel:{{ $phoneDial }}" style="color:#0f172a;">{{ $phone }}</a></td></tr>
                        @endif
                        @if($job)
                            <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Job</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $job->display_service_title ?: 'Job' }}</td></tr>
                            @if($job->scheduled_at)
                                <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">When</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($job->scheduled_at) }}</td></tr>
                            @endif
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    @endif
@endsection

@section('cta_label', $ctaLabel)
@section('cta_url', $ctaUrl)
