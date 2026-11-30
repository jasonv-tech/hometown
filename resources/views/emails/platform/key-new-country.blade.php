@extends('emails.layouts.master')

@section('title', 'Your API key was used from a new country')
@section('preheader', "{$name} made a call from {$country} for the first time.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">A call from a new country</h1>
    <p>Your key <strong>{{ $name }}</strong> (<code>{{ $prefix }}</code>) was used from <strong>{{ $country }}</strong> for the first time.</p>
    @if ($paused)
        <p>We paused the key. If the call was yours, resume it from the dashboard. If it was not, revoke it and create a new one.</p>
    @else
        <p>If the call was yours, there is nothing to do. If it was not, revoke the key in the dashboard and create a new one.</p>
    @endif
@endsection

@section('cta_label', 'Open the dashboard')
@section('cta_url', $url)
