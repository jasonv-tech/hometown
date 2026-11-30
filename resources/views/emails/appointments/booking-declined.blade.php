@extends('emails.layouts.master')

@section('title', 'Appointment not going ahead')
@section('preheader', 'Your '.$serviceName.' appointment won’t go ahead.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Your {{ $serviceName }} appointment won’t go ahead</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">We had to call off your {{ $serviceName }} appointment with {{ $companyName }}{{ $scheduledAt ? ' on '.\App\Support\EmailDate::at($scheduledAt) : '' }}, so {{ $companyName }} won’t be coming.</p>
    <p style="margin:0;">Homie can find you another pro. If you have questions, call us at {{ \App\Support\Contact::PHONE }}.</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Appointment</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Pro</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Date</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($scheduledAt) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Find another pro')
@section('cta_url', $bookAgainUrl)
