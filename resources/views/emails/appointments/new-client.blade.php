@extends('emails.layouts.master')

@section('title', 'New booking')
@section('preheader', 'A new customer booked you.')
@section('eyebrow', 'Your job')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">You have a new booking</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">A new customer booked a job with you.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        Reach out to introduce yourself and confirm the details.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">New customer</p>
                <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#0f172a;">{{ $appointment->user->name ?? 'New customer' }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service requested</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Scheduled for</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::day($scheduledAt) }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Time</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::time($scheduledAt) }}</td></tr>
                    @if($appointment->user && $appointment->user->phone)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Contact</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $appointment->user->phone }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Open the job')
@section('cta_url', url('/portal/contractor/projects/'.$appointment->id))
