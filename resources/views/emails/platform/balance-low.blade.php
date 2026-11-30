@extends('emails.layouts.master')

@section('title', $exhausted ? 'Your credits ran out' : 'Your credits are running low')
@section('preheader', $exhausted ? 'Live estimates answer 402 until credits are added.' : "{$remaining} live credits left.")
@section('eyebrow', 'Estimate API')

@section('body')
    @if ($exhausted)
        <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your credits ran out</h1>
        <p><strong>{{ $account }}</strong> has no live credits left. Until credits are added, live estimates answer 402 with the code <code>insufficient_credits</code>. Test keys keep working.</p>
    @else
        <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your credits are running low</h1>
        <p><strong>{{ $account }}</strong> has {{ $remaining }} live credits left, 20% or less of what your current lots started with. A text estimate uses 10 credits, one with photos 25, and a follow-up 5.</p>
    @endif
    <p>The dashboard shows your balance and when each lot expires.</p>
@endsection

@section('cta_label', 'Open the dashboard')
@section('cta_url', $url)
