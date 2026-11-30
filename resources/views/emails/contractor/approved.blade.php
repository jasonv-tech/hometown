@extends('emails.layouts.master')

@section('title', 'You are verified')
@section('preheader', $stillNeeded === [] ? 'Customers can now find and book you through Homie.' : 'Finish your profile so customers can find you.')
@section('lang', $user->language ?? 'en')
@section('eyebrow', 'Verified')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">You’re verified, {{ $userName }}.</h1>
    @if ($stillNeeded === [])
        <p>Our team has verified your business. Customers can now find and book you through Homie, our scheduling assistant. To share a booking page of your own, pick its public URL under Public page.</p>

        <div class="alert-success" style="margin-top:14px;">
            <strong>Keep your calendar and service area up to date.</strong> Homie uses them to book you only when and where you work.
        </div>
    @else
        <p>Our team has verified your business. Customers can find and book you through Homie once your profile has:</p>
        <ul style="margin:8px 0 0;padding-left:20px;">
            @foreach ($stillNeeded as $item)
                <li style="margin:4px 0;">{{ $item }}</li>
            @endforeach
        </ul>
        <p style="margin-top:14px;">It takes a few minutes, and your profile shows to customers as soon as it’s done.</p>
    @endif
@endsection

@section('cta_label', $stillNeeded === [] ? 'Open your dashboard' : 'Finish your profile')
@section('cta_url', $stillNeeded === [] ? ($loginUrl ?? url('/portal/contractor')) : url('/portal/account'))
