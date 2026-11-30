@extends('emails.layouts.master')

@section('title', 'Reset your password')
@section('preheader', 'Set a new password for your Hometown Workforce account.')
@section('eyebrow', 'Password reset')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Reset your password</h1>
    <p>We got a request to reset the password on your Hometown Workforce account. Use the button below to choose a new one. The button works for {{ (int) config('auth.passwords.users.expire', 60) }} minutes.</p>
    <p class="small" style="color:#64748b;margin-top:6px;">If you didn’t ask for this, you can ignore this email. Your password stays the same.</p>
@endsection

@section('cta_label', 'Reset password')
@section('cta_url', $url ?? '#')
