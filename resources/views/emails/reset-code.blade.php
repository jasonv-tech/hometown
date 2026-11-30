@extends('emails.layouts.master')

@section('title', 'Your reset code')
@section('preheader', 'Your code to set a new Hometown Workforce password.')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your reset code</h1>
    <p>Enter this code in the Hometown Workforce app to choose a new password.</p>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;margin-top:12px;">
        <p style="margin:0;font-family:'SF Mono',Menlo,Consolas,monospace;font-size:22px;font-weight:700;letter-spacing:6px;color:#0f172a;">{{ $code }}</p>
    </div>
    <p class="small" style="margin:12px 0 0;color:#64748b;">
        The code works for {{ $minutes }} minutes. If you didn’t ask for it, you can ignore this email. Your password stays the same.
    </p>
@endsection
