@extends('emails.layouts.master')

@section('title', 'Your webhook endpoint was disabled')
@section('preheader', 'It failed every retry for about three days, so Hometown stopped sending it events.')
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your webhook endpoint was disabled</h1>
    <p>Hometown could not deliver to <strong>{{ $endpoint }}</strong> ({{ $environment }}). Every retry over about three days failed, so the endpoint was disabled and Hometown stopped sending events to it.</p>
    <p>The dashboard shows what the endpoint answered on each attempt. Once it answers with a 2xx status again, enable it and redeliver the events you missed. Events are kept for 30 days.</p>
@endsection

@section('cta_label', 'Open webhooks')
@section('cta_url', $url)
