@extends('emails.layouts.master')

@section('title', 'New request: '.$row->name)
@section('preheader', $row->requester_name.' asked for an app or plugin on the requests page.')
@section('eyebrow', 'Requests page')

@section('body')
    <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">{{ $row->name }}</h1>
    <p style="margin:0 0 12px;color:#475569;">
        {{ $row->kind === 'app' ? 'App' : 'Plugin' }} for {{ $row->side === 'pros' ? 'pros' : 'customers' }}{{ $row->category ? ', '.$row->category : '' }}.
        From {{ $row->requester_name }}, {{ $row->requester_email }}. Reply to this email to answer them.
    </p>
    <div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;white-space:pre-line;margin:0 0 20px;">{{ $row->text }}</div>
    <p style="margin:0 0 8px;">It shows on the requests page only after you approve it.</p>
    <p style="margin:0;">
        <a href="{{ $approveUrl }}" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#ffffff;border-radius:999px;text-decoration:none;font-weight:600;margin-right:8px;">Approve</a>
        <a href="{{ $rejectUrl }}" style="display:inline-block;padding:10px 18px;border:1px solid #cbd5e1;color:#0f172a;border-radius:999px;text-decoration:none;font-weight:600;">Reject</a>
    </p>
@endsection

@section('footer')
    Sent to the Hometown Workforce team from the requests page. The links work for 30 days.
@endsection
