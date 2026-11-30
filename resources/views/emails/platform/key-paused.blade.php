@extends('emails.layouts.master')

@section('title', 'We paused your API key')
@section('preheader', "Calls with {$prefix} are refused until you resume the key.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">We paused your API key</h1>
    <p>We paused <strong>{{ $name }}</strong> (<code>{{ $prefix }}</code>, {{ $environment }}) because {{ $why }}. Until you resume it, calls with this key get a 403 with the code <code>api_key_paused</code>.</p>
    <p>If the activity was yours, open the dashboard and resume the key. You will be asked for your password. If it was not yours, revoke the key and create a new one.</p>
    <p class="small" style="color:#64748b;margin-top:6px;">You can change which keys pause on their own in the dashboard.</p>
@endsection

@section('cta_label', 'Open the dashboard')
@section('cta_url', $url)
