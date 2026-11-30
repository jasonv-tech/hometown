@extends('emails.layouts.master')

@section('title', 'How did it go?')
@section('preheader', 'Share your experience with a quick review.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Share your experience</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">How did your {{ $serviceName }} appointment with {{ $companyName }} go? Your review helps other homeowners choose a pro.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        Honest reviews, good or bad, also help {{ $companyName }} improve.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Recent service</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Pro</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyName }}</td></tr>
                    @if($happenedAt)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Completed</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::day($happenedAt) }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Leave a review')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id.'?rate=1'))
