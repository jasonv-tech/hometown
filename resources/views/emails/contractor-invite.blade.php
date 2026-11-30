@extends('emails.layouts.master')

@section('title', 'Invitation to Hometown Workforce')
@section('preheader', 'Pros on Hometown Workforce get booked through Homie and pass jobs to each other.')
@section('eyebrow', 'Contractor invite')

@php
    $inviterName = trim(($inviter->first_name ?? '') . ' ' . ($inviter->last_name ?? '')) ?: 'A Hometown contractor';
@endphp

@section('body')
    <h1 style="margin:0 0 12px;font-size:24px;font-weight:700;letter-spacing:-0.01em;">{{ $inviterName }} thinks you’d be a great fit for Hometown Workforce.</h1>
    <p style="margin:0 0 12px;">Hometown Workforce connects local pros with homeowners who need work done. Customers book pros through Homie, our scheduling assistant, and pros pass jobs to each other.</p>

    @if($note)
        <blockquote style="margin:16px 0 0;padding:12px 16px;border-left:4px solid #171717;background:#f4f4f4;border-radius:6px;color:#312e81;font-size:14px;line-height:1.55;">
            &ldquo;{{ $note }}&rdquo;
        </blockquote>
    @endif

    <p class="small" style="margin:16px 0 0;font-size:12px;color:#94a3b8;">
        Or copy this link: <span style="word-break:break-all;color:#475569;">{{ $inviteUrl }}</span>
    </p>
@endsection

@section('cta_label', 'Accept and sign up')
@section('cta_url', $inviteUrl)

@section('footer')
    You’re getting this because {{ $inviterName }} added your email on Hometown Workforce. If this feels like a mistake, you can safely ignore it.
@endsection
