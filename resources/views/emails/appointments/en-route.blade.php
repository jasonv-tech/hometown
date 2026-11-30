@extends('emails.layouts.master')

@section('title', 'Your pro is on the way')
@section('preheader', 'Make sure someone is home to let them in.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Your pro is on the way</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">{{ $companyName }} is heading to you now.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        <strong>Before they arrive:</strong> make sure someone is home to let them in and the work area is clear.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Your pro</p>
                <p style="margin:0 0 4px;font-size:16px;font-weight:700;color:#0f172a;">{{ $contractorInfo['company_name'] }}</p>
                @if($contractorInfo['person'])
                    <p class="small" style="margin:0 0 6px;font-size:13px;color:#475569;">{{ $contractorInfo['person'] }}</p>
                @endif
                @if($contractorInfo['phone'])
                    <p style="margin:6px 0 0;font-size:14px;"><a href="tel:{{ $contractorInfo['phone_dial'] }}" style="color:#171717;font-weight:600;text-decoration:none;">Call {{ $contractorInfo['phone'] }}</a></p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Appointment</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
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
