@extends('emails.layouts.master')

@section('title', 'New contractor signup')
@section('preheader', 'A new contractor just signed up and is waiting for verification.')
@section('eyebrow', 'Admin')

@section('body')
    <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">New contractor pending verification</h1>
    <p>A new contractor just registered and is waiting for an admin to review their identity documents.</p>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
        <tr>
            <td style="padding:14px 16px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" class="row">
                    <tr>
                        <td class="label">Name</td>
                        <td class="value">{{ trim(($contractor->first_name ?? '').' '.($contractor->last_name ?? '')) ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Email</td>
                        <td class="value">{{ $contractor->email }}</td>
                    </tr>
                    <tr>
                        <td class="label">Phone</td>
                        <td class="value">{{ $contractor->phone ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Registered</td>
                        <td class="value">{{ \App\Support\EmailDate::at($contractor->created_at) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p class="small" style="margin-top:14px;color:#64748b;">
        The contractor can already use their own CRM (referrals, network, quick schedule). They will only become matchable to public clients via the AI scheduler after you approve their verification documents.
    </p>
@endsection

@section('cta_label', 'Review verification queue')
@section('cta_url', $reviewUrl)
