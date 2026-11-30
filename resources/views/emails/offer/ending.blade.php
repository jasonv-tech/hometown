@extends('emails.layouts.master')

@section('title', 'Hometown Workforce')
@section('preheader', $preheader)
@section('lang', 'en')

@section('body')
    <div style="font-size:16px;line-height:1.6;">
        {!! $body !!}
    </div>
@endsection

@section('cta_label', 'See what changes')
@section('cta_url', $planUrl)
