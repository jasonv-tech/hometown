@extends('emails.layouts.master')

@section('title', $title)
@section('preheader', "{$who}: \"" . \Illuminate\Support\Str::limit($preview, 80) . "\"")
@section('eyebrow', 'Unread message')

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">Hi {{ $receiverName }},</h1>
    <p style="margin:0 0 12px;">{{ $lead }}</p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:14px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Preview</p>
                <p style="margin:0;padding:12px 14px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;font-size:14px;color:#0f172a;line-height:1.5;white-space:pre-line;">{{ $preview }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 0;">
                <p class="small" style="margin:0;font-size:12px;color:#64748b;">
                    Open the conversation to reply. We won’t send another reminder about these messages.
                </p>
            </td>
        </tr>
    </table>
@endsection

@section('cta_label', 'Open the conversation')
@section('cta_url', $threadUrl)
