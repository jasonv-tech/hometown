@extends('emails.layouts.master')

@section('title', 'This job needs an update')
@section('preheader', 'Your '.$serviceTitle.' job is still open. Open it and say whether it was done.')
@section('eyebrow', 'Reminder')

@php
    $when = \App\Support\EmailDate::at($scheduledAt);
    $overdue = $hoursOverdue >= 48
        ? intdiv($hoursOverdue, 24).' days'
        : $hoursOverdue.' '.\Illuminate\Support\Str::plural('hour', $hoursOverdue);
    $cancelIn = $daysUntilCancel.' '.\Illuminate\Support\Str::plural('day', $daysUntilCancel);
@endphp

@section('alert')
    <div style="padding:14px 18px;background:#f5f5f5;border:1px solid #e5e5e5;border-radius:10px;color:#c2410c;font-size:13px;">
        @if($warningNumber === 1)
            <strong>Update needed.</strong>
        @elseif($warningNumber === 2)
            <strong>Still open.</strong> If this job isn’t updated, we’ll cancel it automatically in {{ $cancelIn }}.
        @else
            <strong>Last reminder.</strong> In {{ $cancelIn }} we’ll cancel this job automatically.
        @endif
    </div>
@endsection

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Hi {{ $contractorName }},</h1>
    <p style="margin:0 0 12px;">
        Your <strong>{{ $serviceTitle }}</strong> job{{ $customerName ? ' for '.$customerName : '' }} was scheduled for <strong>{{ $when }}</strong>,
        {{ $overdue }} ago, and it still isn’t marked done.
    </p>
    <p style="margin:0 0 12px;">
        Open the job and say whether it was done, so the customer knows where things stand.
    </p>
    <p style="margin:0 0 12px;">
        If you already marked it done in the app, open the job with the button below and mark it done there too. For now, the app doesn’t close the job on the web.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Job</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Booking #</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $appointment->id }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceTitle }}</td></tr>
                    @if($customerName)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Customer</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $customerName }}</td></tr>
                    @endif
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Scheduled for</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $when }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Overdue by</td><td style="padding:3px 0;font-weight:600;color:#dc2626;text-align:right;">{{ $overdue }}</td></tr>
                    @if($warningNumber >= 2)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Cancels in</td><td style="padding:3px 0;font-weight:700;color:#dc2626;text-align:right;">{{ $cancelIn }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Open the job')
@section('cta_url', $detailUrl)
