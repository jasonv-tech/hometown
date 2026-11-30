@extends('emails.layouts.master')

@section('title', $headline)
@section('preheader', "Live keys keep working until {$graceEnds}.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">{{ $headline }}</h1>
    <p>The <a href="{{ $termsUrl }}">API Terms</a> and the <a href="{{ $dpaUrl }}">Data Processing Agreement</a> of {{ $dated }} apply to <strong>{{ $account }}</strong>, and the account has not accepted them yet.</p>
    <p>Your live keys keep working until {{ $graceEnds }}. After that, calls with them get a 403 with the code <code>terms_not_accepted</code> until the account owner accepts. Test keys are not affected.</p>
    <p>Accepting takes one click in the dashboard.</p>
@endsection

@section('cta_label', 'Review and accept')
@section('cta_url', $url)
