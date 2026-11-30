@extends('emails.layouts.master')

@section('title', $builder->name.' wants to build '.$requestName)
@section('preheader', 'A developer said they will build a request.')
@section('eyebrow', 'Requests page')

@section('body')
    <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">{{ $builder->name }} wants to build {{ $requestName }}</h1>
    <p style="margin:0 0 12px;color:#475569;">{{ $builder->email }}. Reply to this email to answer them.</p>
    @if ($builder->link)
        <p style="margin:0 0 12px;">Their work: <a href="{{ $builder->link }}">{{ $builder->link }}</a></p>
    @endif
    @if ($builder->note)
        <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;white-space:pre-line;margin:0 0 12px;">{{ $builder->note }}</div>
    @endif
    <p style="margin:0;"><a href="{{ $requestUrl }}">See the request</a></p>
@endsection

@section('footer')
    Sent to the Hometown Workforce team from the requests page.
@endsection
