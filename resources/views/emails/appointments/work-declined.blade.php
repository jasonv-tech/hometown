@extends('emails.layouts.master')

@section('title', 'Booking declined')
@section('preheader', 'Our team declined the '.$serviceName.' booking.')
@section('eyebrow', 'Your job')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">We declined this booking</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">Our team declined the {{ $serviceName }} booking for {{ $customerName }}, so it’s off your schedule.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">Questions? Call us at {{ \App\Support\Contact::PHONE }}.</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Job</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Customer</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $customerName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Date</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($scheduledAt) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Call us')
@section('cta_url', 'tel:'.\App\Support\Contact::PHONE_DIAL)
