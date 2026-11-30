@extends('emails.layouts.master')

@section('title', $isApproved ? 'Profile change approved' : 'Profile change not approved')
@section('preheader', $isApproved
    ? 'Your profile update is now live.'
    : 'Your profile update was not approved. You can edit it and send it again.')
@section('lang', $request->user?->language ?? 'en')

@section('body')
    @if ($isApproved)
        <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">Your profile change is live</h1>
        <p>Our team approved your update. Your changes now show on your profile, and Homie uses them when it books you.</p>
    @else
        <h1 style="font-size:22px;font-weight:700;margin:0 0 12px;">Your profile change wasn’t approved</h1>
        <p>Our team didn’t approve your last update, so your profile stays as it was.</p>
        @if (! empty($rejectionReason))
            <div class="alert-warning" style="margin-top:8px;">
                <strong>Reason:</strong> {{ $rejectionReason }}
            </div>
        @endif
    @endif

    @if (! empty($fieldDiffs))
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
            <tr>
                <td style="padding:14px 16px;">
                    <p class="small" style="margin:0 0 8px;font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#64748b;">{{ $isApproved ? 'Applied changes' : 'Changes that were not applied' }}</p>
                    @foreach ($fieldDiffs as $field => $diff)
                        <div style="padding:6px 0;">
                            <p style="margin:0;font-size:13px;color:#0f172a;">
                                <strong>{{ str_replace('_', ' ', ucfirst($field)) }}:</strong>
                                <span class="small" style="color:#64748b;">{{ $diff['to'] ?? '—' }}</span>
                            </p>
                        </div>
                    @endforeach
                </td>
            </tr>
        </table>
    @endif
@endsection

@section('cta_label', $isApproved ? 'View my profile' : 'Edit profile again')
@section('cta_url', $profileUrl)
