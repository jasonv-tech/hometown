@extends('emails.layouts.master')

@section('title', 'Appointment rescheduled')
@section('preheader', 'Your '.$serviceName.' appointment has a new time.')
@section('eyebrow', 'Your appointment')

@section('alert')
    <div class="alert-warning" style="text-align:center;">
        <strong>New time</strong><br>
        <span style="font-size:18px;font-weight:700;color:#c2410c;">{{ \App\Support\EmailDate::day($scheduledAt) }}</span><br>
        <span style="font-size:15px;font-weight:600;color:#c2410c;">{{ \App\Support\EmailDate::time($scheduledAt) }}</span>
    </div>
@endsection

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Your appointment has a new time</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0;">
        Your {{ $serviceName }} appointment with {{ $companyName }} moved to the time shown above.
        @if($replyReachesPro)
            If it doesn’t work for you, reply to this email to reach them.
        @else
            If it doesn’t work for you, call us at {{ \App\Support\Contact::PHONE }}.
        @endif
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
                    @if($priceMin > 0 || $price > 0)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">{{ ($priceMin ?? 0) > 0 ? 'Estimate' : 'Price' }}</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $displayPrice }}</td></tr>
                    @endif
                </table>
                @if($priceMin > 0 || $price > 0)
                    <p class="small" style="margin:6px 0 0;font-size:11px;font-style:italic;color:#94a3b8;">* Parts and materials are extra.</p>
                @endif
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'View your appointment')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id))
