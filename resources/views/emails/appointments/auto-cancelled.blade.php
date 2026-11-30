@extends('emails.layouts.master')

@section('title', 'Appointment cancelled')
@section('preheader', $audience === 'client'
    ? 'Your '.$serviceTitle.' appointment was cancelled because it was never marked done.'
    : 'The '.$serviceTitle.' job was cancelled because it was never marked done.')
@section('eyebrow', 'Cancelled')

@php
    $when = \App\Support\EmailDate::at($scheduledAt);
@endphp

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Hi {{ $recipientName }},</h1>
    @if($audience === 'client')
        <p style="margin:0 0 12px;">
            Your <strong>{{ $serviceTitle }}</strong> appointment with {{ $companyName }} on <strong>{{ $when }}</strong>
            was cancelled because it was never marked done.
        </p>
        <p style="margin:0 0 12px;">
            If the work was done, you can still rate {{ $companyName }} below. Your rating helps them and the next homeowner choosing a pro.
        </p>
    @else
        <p style="margin:0 0 12px;">
            The <strong>{{ $serviceTitle }}</strong> job{{ $customerName ? ' for '.$customerName : '' }} scheduled for <strong>{{ $when }}</strong>
            was cancelled because it was never marked done.
        </p>
        <p style="margin:0 0 12px;">
            If you did the job, open it and tap <strong>It was done</strong> within 30 days, so it counts as finished. If it didn’t happen, you don’t need to do anything.
        </p>
    @endif
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">{{ $audience === 'client' ? 'Appointment' : 'Job' }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Booking #</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $appointment->id }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceTitle }}</td></tr>
                    @if($audience === 'client')
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Pro</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyName }}</td></tr>
                    @elseif($customerName)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Customer</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $customerName }}</td></tr>
                    @endif
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Originally scheduled</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $when }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Status</td><td style="padding:3px 0;font-weight:700;color:#dc2626;text-align:right;">Cancelled automatically</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@if($audience === 'client' && $rateUrl)
    @section('cta_label', 'Rate your pro')
    @section('cta_url', $rateUrl)
@elseif($audience !== 'client')
    @section('cta_label', 'Open the job')
    @section('cta_url', url('/portal/contractor/projects/'.$appointment->id))
@endif
