@extends('emails.layouts.master')

@section('title', 'Profile change pending review')
@section('preheader', 'A verified contractor changed a critical profile field. It needs a quick review.')
@section('eyebrow', 'Admin')

@section('body')
    {{-- Subject already says "Profile change pending review: NAME" — don't repeat it as an h1.
         Lead with the actor + verb so Gmail's preview reads naturally next to the subject. --}}
    <p style="font-size:16px;margin:0 0 12px;">
        <strong>{{ trim(($contractor->first_name ?? '').' '.($contractor->last_name ?? '')) ?: $contractor->email }}</strong>
        edited their profile. Because they’re already verified, the change is on hold until you approve it.
    </p>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
        <tr>
            <td style="padding:14px 16px;">
                <p class="small" style="margin:0 0 8px;font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#64748b;">Pending changes</p>
                @foreach ($fieldDiffs as $field => $diff)
                    <div style="padding:8px 0;border-bottom:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:13px;font-weight:600;color:#0f172a;">{{ str_replace('_', ' ', ucfirst($field)) }}</p>
                        <p class="small" style="margin:4px 0 0;font-size:12px;color:#64748b;">
                            <span style="color:#dc2626;text-decoration:line-through;">{{ $diff['from'] ?? '—' }}</span>
                            <span style="margin:0 6px;color:#94a3b8;">→</span>
                            <span style="color:#059669;font-weight:600;">{{ $diff['to'] ?? '—' }}</span>
                        </p>
                    </div>
                @endforeach
            </td>
        </tr>
    </table>
@endsection

{{-- Plain text — the master layout escapes when rendering @yield('cta_label'), so do not pre-encode entities here. --}}
@section('cta_label', 'Review and decide')
@section('cta_url', $reviewUrl)
