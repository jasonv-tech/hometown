@extends('emails.layouts.master')

@section('title', 'Quote approved')
@section('preheader', 'The customer approved your quote.')
@section('eyebrow', 'Quote approved')

@section('body')
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:700;letter-spacing:-0.01em;">Quote {{ $quoteNumber }} was approved</h1>
    <p style="margin:0;"><strong style="color:#0f172a;">{{ $customerName }}</strong> approved your quote. Get in touch to set a date for the work.</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background:#f0fdf4;border-radius:12px;border:1px solid #bbf7d0;margin-top:8px;">
        <tr>
            <td style="padding:20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding:0 0 8px;font-size:13px;color:#64748b;font-weight:500;">Customer</td>
                        <td style="padding:0 0 8px;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ $customerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding:0 0 8px;font-size:13px;color:#64748b;font-weight:500;">Total</td>
                        <td style="padding:0 0 8px;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ $totalFormatted }}</td>
                    </tr>
                    @if($signedAt)
                        <tr>
                            <td style="padding:0 0 0;font-size:13px;color:#64748b;font-weight:500;">Signed</td>
                            <td style="padding:0 0 0;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ \App\Support\EmailDate::at($signedAt) }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Open the quote')
@section('cta_url', $viewUrl)

@section('footer')
    This notification was sent because a customer approved a quote on your Hometown Workforce account.
@endsection
