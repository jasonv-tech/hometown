@extends('emails.layouts.master')

@section('title', $title)
@section('preheader', $needsId ? 'Send a photo of the front of your ID so we can verify you.' : 'You can schedule your own jobs while we verify your business.')
@section('lang', $user->language ?? 'en')
@section('eyebrow', 'Verification')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Welcome aboard, {{ $userName }}.</h1>
    @if ($needsId)
        <p>Send us a photo of the front of your ID from your verification page. A person on our team checks it and your business as soon as it’s in, and emails you when it’s done.</p>
    @else
        <p>A person on our team is checking your business details and your ID, and we’ll email you when it’s done.</p>
    @endif
    <p>In the meantime you can schedule your own jobs and keep your customers in the portal.</p>

    <div class="alert-info" style="margin-top:14px;">
        Once you’re verified, customers can find and book you through Homie.
    </div>

    <p style="margin-top:18px;font-size:14px;color:#475569;">{{ $needsId ? 'Your verification page also takes your license, your insurance and your business details.' : 'Need to add a document or fix your business details? Open your verification below.' }}</p>
@endsection

@section('cta_label', $needsId ? 'Send your ID' : 'Open your verification')
@section('cta_url', url('/portal/contractor/verification'))
