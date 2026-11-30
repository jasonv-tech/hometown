@extends('emails.layouts.master')

@section('title', 'Quote declined')
@section('preheader', 'The customer declined your quote.')
@section('eyebrow', 'Quote declined')

@if($declineReason)
    @section('alert')
        <div class="alert-danger">
            <strong>Reason:</strong> {{ $declineReason }}
        </div>
    @endsection
@endif

@section('body')
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:700;letter-spacing:-0.01em;">Quote {{ $quoteNumber }} was declined</h1>
    <p style="margin:0 0 12px;"><strong style="color:#0f172a;">{{ $customerName }}</strong> declined quote {{ $quoteNumber }}.</p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">You can call them to talk about a smaller job or another price.</p>
@endsection

@section('cta_label', 'Open the quote')
@section('cta_url', $viewUrl)

@section('footer')
    This notification was sent because a customer declined a quote on your Hometown Workforce account.
@endsection
