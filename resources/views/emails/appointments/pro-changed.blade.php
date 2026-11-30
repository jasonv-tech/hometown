@extends('emails.layouts.master')

@section('title', 'A new pro for your appointment')
@section('preheader', $companyName.' is taking your '.$serviceName.' appointment, at the same time.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $companyName }} is taking your appointment</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">
        @if($movedByTheTeam ?? false)
            Our team moved your {{ $serviceName }} to {{ $companyName }}.
        @else
            {{ $passedBy }} can’t do your {{ $serviceName }}, so they passed it to {{ $companyName }}.
        @endif
        The time stays the same{{ $scheduledAt ? ': '.\App\Support\EmailDate::at($scheduledAt) : '' }}.
    </p>
    <p style="margin:0;">
        @if($contractorInfo['phone'])
            {{-- Named: "them" could be either business. --}}
            You can reach {{ $companyName }} at <a href="tel:{{ $contractorInfo['phone_dial'] }}" style="color:#171717;text-decoration:none;">{{ $contractorInfo['phone'] }}</a>.
        @endif
        If you’d rather not go ahead, you can cancel from your appointment page.
    </p>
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

@section('cta_label', 'View your appointment')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id))
