@extends('emails.layouts.master')

@section('title', 'Ticket #'.$ticket->id)
@section('preheader', 'Ticket #' . $ticket->id . ': ' . $ticket->subject)
@section('eyebrow', 'Support')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">{{ $who }} opened ticket #{{ $ticket->id }}</h1>
    <p style="margin:0 0 12px;"><strong>{{ $ticket->subject }}</strong></p>
    <p class="muted" style="margin:0;font-size:14px;color:#475569;">Answer it in the panel. They get your answer by email.</p>
@endsection

@section('details')
    @php
        $priorityBg = match($ticket->priority ?? 'medium') {
            'high' => '#fecaca',
            'low' => '#dcfce7',
            default => '#f5f5f5',
        };
        $priorityText = match($ticket->priority ?? 'medium') {
            'high' => '#991b1b',
            'low' => '#166534',
            default => '#c2410c',
        };
    @endphp
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Ticket summary</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Ticket ID</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">#{{ $ticket->id }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Subject</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $ticket->subject }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Priority</td><td style="padding:3px 0;text-align:right;"><span style="display:inline-block;background:{{ $priorityBg }};color:{{ $priorityText }};padding:2px 10px;border-radius:12px;font-size:12px;font-weight:600;">{{ ucfirst($ticket->priority ?? 'medium') }}</span></td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Status</td><td style="padding:3px 0;text-align:right;"><span style="display:inline-block;background:#e0f2fe;color:#0369a1;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:600;">{{ ucfirst($ticket->status ?? 'open') }}</span></td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Created</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\EmailDate::at($ticket->created_at) }}</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">From</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Name</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $who }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Email</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $ticket->user->email ?? 'Not given' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Phone</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ \App\Support\Phone::readable((string) ($ticket->user->phone ?? '')) ?? 'Not given' }}</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Message</p>
                <div style="background:#f8fafc;padding:14px 16px;border-radius:8px;font-size:14px;color:#374151;border-left:4px solid #0369a1;line-height:1.55;">{{ $ticket->message }}</div>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Answer in the panel')
@section('cta_url', url('/dashboard/v2/support/'.$ticket->id))

@section('footer')
    Sent to the Hometown Workforce team when someone writes to support.
@endsection
