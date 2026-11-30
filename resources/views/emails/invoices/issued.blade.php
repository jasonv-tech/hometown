@extends('emails.layouts.master')

@section('title', "Invoice {$number} from {$companyName}")
@section('preheader', "{$total}".($dueOn ? ", due {$dueOn}" : ''))
@section('eyebrow', 'Invoice')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $companyName }} sent you an invoice</h1>
    <p style="margin:0 0 12px;">Hi {{ $firstName }},</p>
    <p style="margin:0;">Here is invoice {{ $number }} for {{ $total }}{{ $dueOn ? ", due {$dueOn}" : '' }}. Pay {{ $companyName }} the way you arranged with them{{ $canReply ? ', and reply to this email with any question about it' : '' }}.</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        @foreach($items as $item)
            <tr>
                <td style="padding:6px 0;color:#0f172a;">{{ $item->description }}@if((float) $item->quantity != 1)<span style="color:#64748b;"> × {{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</span>@endif</td>
                <td style="padding:6px 0;font-weight:600;color:#0f172a;text-align:right;white-space:nowrap;">${{ number_format((float) $item->amount, 2) }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:10px 0 0;border-top:1px solid #e2e8f0;font-weight:700;color:#0f172a;">Total</td>
            <td style="padding:10px 0 0;border-top:1px solid #e2e8f0;font-weight:700;color:#0f172a;text-align:right;">{{ $total }}</td>
        </tr>
    </table>
    @if($notes)
        <p style="margin:16px 0 0;font-size:14px;color:#475569;white-space:pre-line;">{{ $notes }}</p>
    @endif
    {{-- A customer the pro added from this invoice has an account but never chose a password. --}}
    <p style="margin:16px 0 0;font-size:13px;color:#64748b;">
        Your invoices are also in your Hometown Workforce account. First time there?
        Use <a href="{{ $setPasswordUrl }}" style="color:#171717;">Forgot password</a> with this email to set a password.
    </p>
@endsection

@section('cta_label', 'View the invoice')
@section('cta_url', $pdfUrl)
