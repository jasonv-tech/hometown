@extends('emails.layouts.master')

@section('title', $onlyTheId ? 'Send your ID' : 'Finish your profile')
@section('preheader', $onlyTheId ? 'We can approve your application once you send your ID.' : 'We can approve your application once you finish a few things.')
@section('lang', $user->language ?? 'en')
@section('eyebrow', 'Almost there')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">You’re almost set, {{ $userName }}.</h1>
    <p>Thanks for signing up with Hometown Workforce. We can approve your application once you {{ $onlyTheId ? 'send a photo of the front of your ID' : 'finish a few things' }}. Then customers in your area can find and book you.</p>

    @if (!empty($missing) && ! $onlyTheId)
        <div class="alert-info" style="margin-top:14px;">
            <strong>What’s left:</strong>
            <ul style="margin:8px 0 0;padding-left:20px;">
                @foreach ($missing as $item)
                    <li style="margin:2px 0;">{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($onlyTheId)
        <p style="margin-top:18px;">Send it from Verification in your account, on the web or in the app. A person on our team checks it against your business.</p>
    @else
        <p style="margin-top:18px;">You can finish your profile on the web or in the app, whichever is easier:</p>
        <ul style="margin:8px 0 0;padding-left:20px;">
            <li style="margin:4px 0;"><strong>On the web:</strong> sign in at {{ \App\Support\SiteHost::canonical() }} and open your Account page. Your ID goes in Verification.</li>
            <li style="margin:4px 0;"><strong>In the app:</strong> download Hometown Workforce from the App Store or Google Play and sign in with the same email and password.</li>
        </ul>
    @endif

    <p style="margin-top:18px;">It takes a few minutes. Then we review your application and email you when customers can book you.</p>
    <p style="font-size:14px;color:#475569;">If you run into trouble, reply to this email.</p>
@endsection

@section('cta_label', $onlyTheId ? 'Send your ID' : 'Finish your profile')
@section('cta_url', $onlyTheId ? $verificationUrl : ($loginUrl ?? url('/login')))
