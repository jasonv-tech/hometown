{{-- What the pro needs about one of their jobs: who, what, when, where, and a way into it. --}}
@extends('emails.layouts.master')

@section('title', $headline)
@section('preheader', $lead)
@section('eyebrow', 'Your job')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $headline }}</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?: 'there' }},</p>
    <p style="margin:0;">{{ $lead }}</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Customer</p>
                <p style="margin:0 0 8px;font-size:18px;font-weight:700;color:#0f172a;">{{ $customerName }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Job</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">{{ $type === 'cancelled' ? 'Was booked for' : 'When' }}</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($scheduledAt) }}</td></tr>
                    @if($address)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Where</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $address }}{{ ($noStreet ?? false) ? ' · no street yet' : '' }}</td></tr>
                    @endif
                    @if($customerPhone)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Phone</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;"><a href="tel:{{ $customerPhoneDial }}" style="color:#0f172a;">{{ $customerPhone }}</a></td></tr>
                    @endif
                    @if($type !== 'cancelled' && $displayPrice)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Price</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $displayPrice }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Open the job')
@section('cta_url', url('/portal/contractor/projects/'.$appointment->id))
