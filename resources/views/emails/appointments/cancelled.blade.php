@extends('emails.layouts.master')

@section('title', $offTheCalendar ? 'Visit taken off the calendar' : 'Appointment cancelled')
@section('preheader', $cancellationLead)
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $offTheCalendar ? 'Visit taken off the calendar' : 'Appointment cancelled' }}</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">{{ $cancellationLead }}</p>
    <p style="margin:0;">
        {{ $cancellationNext }}
        @if($replyReachesPro)
            If you have questions, reply to this email to reach {{ $companyName }}.
        @else
            If you have questions, call us at {{ \App\Support\Contact::PHONE }}.
        @endif
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">{{ $offTheCalendar ? 'Visit taken off the calendar' : 'Cancelled appointment' }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Pro</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Original date</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($scheduledAt) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', $bookAgainLabel)
@section('cta_url', $bookAgainUrl)
