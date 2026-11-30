@extends('emails.layouts.master')

@section('title', 'New quote')
@section('preheader', $companyName . ' sent you a quote to review and approve.')
@section('eyebrow', 'New quote')

@section('body')
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:700;letter-spacing:-0.01em;">{{ $companyName }} sent you a quote</h1>
    <p style="margin:0 0 12px;">Hi {{ $customerName }},</p>
    <p style="margin:0 0 12px;">You have a new quote ready for review. Here are the details:</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;margin-top:8px;">
        <tr>
            <td style="padding:20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding:0 0 10px;font-size:13px;color:#64748b;font-weight:500;">Quote Number</td>
                        <td style="padding:0 0 10px;font-size:13px;color:#0f172a;font-weight:600;text-align:right;">{{ $quoteNumber }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="border-bottom:1px solid #e2e8f0;padding:0 0 4px;"></td>
                    </tr>
                    @foreach($items as $item)
                        <tr>
                            <td style="padding:8px 0 0;font-size:13px;color:#475569;">
                                {{ $item->description }}
                                @if($item->quantity > 1)
                                    <span style="color:#94a3b8;">&times; {{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</span>
                                @endif
                            </td>
                            <td style="padding:8px 0 0;font-size:13px;color:#0f172a;text-align:right;">${{ number_format($item->line_total_cents / 100, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2" style="border-bottom:1px solid #e2e8f0;padding:8px 0 0;"></td>
                    </tr>
                    <tr>
                        <td style="padding:10px 0 0;font-size:15px;color:#0f172a;font-weight:700;">Total</td>
                        <td style="padding:10px 0 0;font-size:15px;color:#0f172a;font-weight:700;text-align:right;">{{ $totalFormatted }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($validUntil)
        <p style="margin:14px 0 0;font-size:13px;color:#64748b;">
            This quote is valid until <strong style="color:#0f172a;">{{ \App\Support\EmailDate::date($validUntil) }}</strong>.
        </p>
    @endif

    <p class="small" style="margin:16px 0 0;font-size:12px;color:#94a3b8;">
        Or copy this link: <span style="word-break:break-all;color:#475569;">{{ $approveUrl }}</span>
    </p>
@endsection

@section('cta_label', 'View & approve quote')
@section('cta_url', $approveUrl)

@section('footer')
    You received this email because {{ $companyName }} sent you a quote through Hometown Workforce. If you believe this was sent in error, you can safely ignore it.
@endsection
