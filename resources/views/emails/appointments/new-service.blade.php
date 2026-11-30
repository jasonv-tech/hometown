@extends('emails.layouts.master')

@section('title', 'Appointment scheduled')
@section('preheader', ($noStreet ?? false) ? 'Your appointment is scheduled. Add your street address so '.$companyName.' knows where to go.' : 'Your appointment is scheduled. '.$companyName.' has the details.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Appointment scheduled</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 8px;">Your {{ $serviceName }} appointment is scheduled. The details are below.</p>
    @if($noStreet ?? false)
        <p style="margin:0 0 8px;"><strong>{{ $companyName }} doesn’t have your street address yet.</strong> Add it on your appointment page, so they know where to go.</p>
    @endif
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
                    @if($priceMin > 0 || $price > 0)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">{{ ($priceMin ?? 0) > 0 ? 'Estimate' : 'Price' }}</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $displayPrice }}</td></tr>
                    @endif
                </table>
                @if($priceMin > 0 || $price > 0)
                    <p class="small" style="margin:6px 0 0;font-size:11px;font-style:italic;color:#94a3b8;">* Parts and materials are extra.</p>
                @endif
            </td>
        </tr>

        <tr>
            <td style="padding:8px 0 0;">
                <div class="alert-info" style="text-align:center;font-weight:500;">{{ $companyName }} has the details and can reach you if anything needs confirming.</div>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'View your appointment')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id))
