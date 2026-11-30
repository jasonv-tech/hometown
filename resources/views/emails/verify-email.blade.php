@extends('emails.layouts.master')

@section('title', 'Verify your email')
@section('preheader', ! empty($inviteCompany)
    ? 'Verify your email to see the quotes, appointments, and invoices from '.$inviteCompany.' in your account.'
    : 'Confirm your email so you can book services and receive updates.')
@section('lang', $user->language ?? 'en')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">
        Verify your email{{ ! empty($user->first_name) ? ', '.e($user->first_name) : '' }}
    </h1>
    @if (! empty($inviteCompany))
        <p>Use the button below to verify <strong>{{ $user->email }}</strong>. After that, the quotes, appointments, and invoices from {{ $inviteCompany }} show up in your account.</p>
    @else
        <p>Use the button below to verify <strong>{{ $user->email }}</strong>.</p>
    @endif
@endsection

@section('cta_label', 'Verify email')
@section('cta_url', $verifyUrl)

@section('details')
    @if (! empty($code))
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;">
            <p class="small" style="margin:0 0 4px;font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#64748b;">Or enter this code in your Hometown Workforce account</p>
            <p style="margin:0;font-family:'SF Mono',Menlo,Consolas,monospace;font-size:22px;font-weight:700;letter-spacing:6px;color:#0f172a;">{{ $code }}</p>
        </div>
    @endif
    <p class="small" style="margin:12px 0 0;color:#64748b;">
        The button and the code work for {{ $expiresIn ?? '24 hours' }}. If you didn’t sign up, you can ignore this email.
    </p>
@endsection

@section('footer')
    You’re getting this because this address was used to sign up on Hometown Workforce.
@endsection
