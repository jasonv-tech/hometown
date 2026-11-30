@extends('emails.layouts.master')

@section('title', 'Unusual activity on your API key')
@section('preheader', "{$name} keeps working. Check that the activity was yours.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Unusual activity on your API key</h1>
    <p>Your key <strong>{{ $name }}</strong> (<code>{{ $prefix }}</code>) looked unusual because {{ $why }}. The key keeps working.</p>
    <p>If the activity was yours, there is nothing to do. If it was not, revoke the key in the dashboard and create a new one.</p>
@endsection

@section('cta_label', 'Open the dashboard')
@section('cta_url', $url)
