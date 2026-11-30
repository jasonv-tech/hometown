@extends('emails.layouts.master')

@section('title', 'Work complete')
@section('preheader', $companyName.' finished the work. Tell us how it went.')
@section('eyebrow', 'Your appointment')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">The work is done</h1>
    <p style="margin:0 0 12px;">Hi {{ $user->first_name ?? $user->name }},</p>
    <p style="margin:0 0 12px;">{{ $companyName }} finished your {{ $serviceName }}.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">
        @if($replyReachesPro)
            If something isn’t right, reply to this email to reach them.
        @else
            If something isn’t right, call us at {{ \App\Support\Contact::PHONE }}.
        @endif
        Thank you for booking through Hometown Workforce.
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Appointment</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Service</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Pro</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyName }}</td></tr>
                    @if($priceMin > 0 || $price > 0)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">{{ ($priceMin ?? 0) > 0 ? 'Estimate' : 'Price' }}</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $displayPrice }}</td></tr>
                    @endif
                </table>
                @if(($priceMin > 0 || $price > 0) && ! $priceIsFinal)
                    <p class="small" style="margin:6px 0 0;font-size:11px;font-style:italic;color:#94a3b8;">* Parts and materials are extra. The final amount is what you and your pro agree on.</p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Share your experience</p>
                <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;">Your review helps other homeowners choose a pro, and helps {{ $companyName }} improve.</p>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Leave a review')
@section('cta_url', url('/portal/client/appointments/'.$appointment->id.'?rate=1'))
