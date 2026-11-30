@extends('emails.layouts.master')

@section('title', 'Your card was declined')
@section('preheader', "Automatic top-ups are paused. {$remaining} live credits left.")
@section('eyebrow', 'Estimate API')

@section('body')
    <h1 style="font-size:24px;font-weight:700;margin:0 0 12px;">Your card was declined</h1>
    <p>The bank declined the card on file for an automatic top-up of <strong>{{ $account }}</strong>. Nothing was charged, and automatic top-ups are paused.</p>
    <p>The account has {{ $remaining }} live credits left. Add a card in Billing to resume automatic top-ups, or buy a pack there.</p>
@endsection

@section('cta_label', 'Open Billing')
@section('cta_url', $url)
