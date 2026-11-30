@extends('emails.layouts.master')

@section('title', 'Work approved')
@section('preheader', 'The customer approved the work you completed.')
@section('eyebrow', 'Your job')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Work approved</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">The customer approved the work you completed.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        Ask the customer for a review while the job is fresh. Reviews help new customers choose you.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Job</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Customer</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $customerName }}</td></tr>
                    @if($priceMin > 0 || $price > 0)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">{{ ($priceMin ?? 0) > 0 ? 'Estimate' : 'Price' }}</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $displayPrice }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection
