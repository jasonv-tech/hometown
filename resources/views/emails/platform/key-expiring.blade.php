@extends('emails.layouts.master')

@section('title', 'Your API key stops working soon')
@section('preheader', "{$prefix} stops working on {$date}.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your API key stops working soon</h1>
    <p>Your {{ $environment }} key <strong>{{ $name }}</strong> (<code>{{ $prefix }}</code>) stops working on {{ $date }}. After that, calls with it get a 401 with the code <code>api_key_expired</code>.</p>
    <p>To keep your integration running, rotate the key in the dashboard and put the new secret in your servers before that date.</p>
@endsection

@section('cta_label', 'Open the dashboard')
@section('cta_url', $url)
