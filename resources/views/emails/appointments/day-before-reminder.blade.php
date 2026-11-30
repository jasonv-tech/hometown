@extends('emails.layouts.master')

@section('title', 'Appointment tomorrow')
@section('preheader', 'Reminder: your appointment is tomorrow.')
@section('eyebrow', 'Reminder')

@section('alert')
    <div class="alert-warning" style="text-align:center;">
        <strong>Scheduled for tomorrow</strong><br>
        <span style="font-size:18px;font-weight:700;color:#c2410c;">{{ \App\Support\EmailDate::time($scheduledAt) }}</span>
    </div>
@endsection

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Appointment reminder</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">Your {{ $serviceName }} appointment with {{ $companyName }} is <strong>tomorrow</strong>.</p>
    @if($noStreet ?? false)
        <p style="margin:0 0 12px;"><strong>{{ $companyName }} doesn’t have your street address yet.</strong> Add it on your appointment page today, so they know where to go.</p>
    @endif
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        <strong>Before your pro arrives:</strong> make sure they can get to the work area.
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
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Date &amp; time</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($scheduledAt) }}</td></tr>
                    @if($contractorInfo['phone'])
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Pro’s phone</td><td style="padding:3px 0;font-weight:600;text-align:right;"><a href="tel:{{ $contractorInfo['phone_dial'] }}" style="color:#171717;text-decoration:none;">{{ $contractorInfo['phone'] }}</a></td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'View your appointment')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id))
