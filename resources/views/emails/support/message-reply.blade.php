@extends('emails.layouts.master')

@section('title', 'Reply on ticket #'.$reply->ticket_id)
@section('preheader', 'Ticket #' . $reply->ticket_id . ': ' . ($reply->ticket->subject ?? ''))
@section('eyebrow', 'Support')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $who }} wrote back on ticket #{{ $reply->ticket_id }}</h1>
    <p style="margin:0;"><strong>{{ $reply->ticket->subject ?? 'No subject' }}</strong></p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Ticket summary</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Ticket ID</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">#{{ $reply->ticket_id }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Subject</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $reply->ticket->subject ?? 'No subject' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Replied at</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($reply->created_at) }}</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">What they wrote</p>
                <div style="background:#f8fafc;padding:14px 16px;border-radius:8px;font-size:14px;color:#374151;border-left:4px solid #0369a1;line-height:1.55;">{{ $reply->message }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">From</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Name</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $who }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Email</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $reply->ticket->user->email ?? 'Not given' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Answer in the panel')
@section('cta_url', url('/dashboard/v2/support/'.$reply->ticket_id))

@section('footer')
    Sent to the Hometown Workforce team when someone writes to support.
@endsection
