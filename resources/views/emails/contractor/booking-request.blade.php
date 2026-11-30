@extends('emails.layouts.master')

@section('title', "New quote request from {$name}")
@section('preheader', \Illuminate\Support\Str::limit($requestText, 90))
@section('eyebrow', 'Your booking page')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $name }} wants a quote</h1>
    <p style="margin:0 0 12px;">They sent this from the {{ $companyName }} booking page.
        @if($email && $phone)
            Reply to this email to answer them, or call or text them.
        @elseif($email)
            Reply to this email to answer them.
        @elseif($phone)
            Call or text them at the number below.
        @endif
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;">
                @if($service)
                    <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">What they need</p>
                    <p style="margin:0 0 12px;font-weight:600;color:#0f172a;">{{ $service }}</p>
                @endif
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Their message</p>
                <p style="margin:0 0 12px;padding:12px 14px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;font-size:14px;color:#0f172a;line-height:1.5;white-space:pre-line;">{{ $requestText }}</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    @if($phone)
                        <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Phone</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;"><a href="tel:{{ $phoneDial }}" style="color:#0f172a;">{{ $phone }}</a></td></tr>
                    @endif
                    @if($email)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Email</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $email }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'See it in your leads')
@section('cta_url', url('/portal/contractor/leads'))
