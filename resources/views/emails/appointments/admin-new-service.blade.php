@extends('emails.layouts.master')

@section('title', 'New service scheduled (admin booking)')
@section('preheader', 'A new service was just scheduled. Full booking details inside.')
@section('eyebrow', 'Admin')

@php
    $clientPhone = trim((string) ($appointment->contact_phone ?? $client->phone ?? ''));
    $hasPhone = $clientPhone !== '';
    $hasStreet = $clientAddress !== 'Not provided' && stripos($clientAddress, ',') !== false && preg_match('/\d/', $clientAddress);
    $missing = [];
    if (! $hasPhone) $missing[] = 'phone';
    if (! $hasStreet) $missing[] = 'street address';

    $scheduledAt = \App\Support\EmailDate::at($appointment->scheduled_at);
    $createdAt = \App\Support\EmailDate::at($appointment->created_at);
    $clientName = $client->name ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')) ?: 'N/A';
    $contractorName = $contractor->name ?? trim(($contractor->first_name ?? '') . ' ' . ($contractor->last_name ?? '')) ?: 'N/A';

    // AI-driven bookings carry richer service info on the appointment itself.
    $isAiBooking = (bool) ($appointment->created_by_ai ?? false);
    $serviceTitle = $appointment->service_title ?: $serviceName;
    $serviceDescription = $appointment->service_description;
    $serviceIntent = $appointment->service_intent;
    $priceRange = $appointment->price_range
        ?: ($appointment->price_min && $appointment->price_max && $appointment->price_min != $appointment->price_max
            ? '$' . number_format((float) $appointment->price_min, 0) . '-$' . number_format((float) $appointment->price_max, 0)
            : null);

    // Compact "is this a returning customer?" marker.
    $clientPriorBookings = max(0, \App\Models\Appointment::where('user_id', $client->id)->where('id', '!=', $appointment->id)->count());

    // Hometown-fallback flag — useful so reps know they need to manually
    // route this booking to a real contractor.
    $isHometownFallback = (bool) ($company->is_admin ?? false);
@endphp

@if(count($missing) > 0)
    @section('alert')
        <div style="padding:14px 18px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;color:#991b1b;font-size:13px;">
            <strong>Missing contact info:</strong> {{ implode(' + ', $missing) }}. Reach out via email to confirm before going on-site.
        </div>
    @endsection
@endif

@section('body')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-0.01em;">New service scheduled</h1>
    <p style="margin:0 0 12px;">
        <strong>{{ $serviceTitle }}</strong>@if($packageName && $packageName !== $serviceTitle) · {{ $packageName }}@endif<br>
        Scheduled for <strong>{{ $scheduledAt }}</strong>{{ $priceRange ? ' · ' . $priceRange : '' }}.
    </p>
    <p class="small" style="margin:0;font-size:12px;color:#64748b;">
        Booking #{{ $appointment->id }} · created {{ $createdAt }}
        @if($isAiBooking) · booked via AI chat @endif
        @if($isHometownFallback) · <span style="color:#c2410c;font-weight:600;">Hometown fallback: assign a real contractor</span> @endif
        @if($clientPriorBookings > 0) · returning customer ({{ $clientPriorBookings }} prior booking{{ $clientPriorBookings === 1 ? '' : 's' }}) @endif
    </p>
@endsection

@section('details')
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:8px;">
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Service</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Title</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $serviceTitle }}</td></tr>
                    @if($serviceDescription)
                        <tr><td class="small" style="padding:3px 0;color:#475569;vertical-align:top;">Description</td><td style="padding:3px 0;color:#0f172a;line-height:1.5;">{{ $serviceDescription }}</td></tr>
                    @endif
                    @if($serviceIntent)
                        <tr><td class="small" style="padding:3px 0;color:#475569;">Intent slug</td><td style="padding:3px 0;font-family:monospace;font-size:12px;color:#475569;">{{ $serviceIntent }}</td></tr>
                    @endif
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Status</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ ucfirst($appointment->status ?? 'scheduled') }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Estimate</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $priceRange ?? $appointment->display_price }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Time estimate</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $appointment->time_estimate_minutes ? $appointment->time_estimate_minutes . ' minutes' : 'N/A' }}</td></tr>
                </table>
                <p class="small" style="margin:6px 0 0;font-size:11px;font-style:italic;color:#94a3b8;">* Parts and materials are extra.</p>
            </td>
        </tr>

        <tr>
            <td style="padding:14px 0;border-bottom:1px solid #e2e8f0;">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Client</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Name</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $clientName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Email</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $client->email ?? 'N/A' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Phone</td><td style="padding:3px 0;font-weight:600;color:{{ $hasPhone ? '#0f172a' : '#dc2626' }};">{{ $hasPhone ? $clientPhone : 'Not collected' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Service address</td><td style="padding:3px 0;font-weight:600;color:{{ $hasStreet ? '#0f172a' : '#dc2626' }};">{{ $clientAddress }}{{ $hasStreet ? '' : ' (no street, only ZIP/city)' }}</td></tr>
                </table>
            </td>
        </tr>

        <tr>
            <td style="padding:14px 0;{{ !empty($appointment->details) ? 'border-bottom:1px solid #e2e8f0;' : '' }}">
                <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Contractor</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr><td class="small" style="padding:3px 0;color:#475569;width:140px;">Company</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $company->name ?? 'N/A' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Owner</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $contractorName }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Email</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $contractor->email ?? 'N/A' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Phone</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $contractor->phone ?? 'N/A' }}</td></tr>
                    <tr><td class="small" style="padding:3px 0;color:#475569;">Company address</td><td style="padding:3px 0;font-weight:600;color:#0f172a;text-align:right;">{{ $companyAddress }}</td></tr>
                </table>
            </td>
        </tr>

        @if(!empty($appointment->details))
            <tr>
                <td style="padding:14px 0;">
                    <p class="small" style="margin:0 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:1.4px;color:#64748b;">Job details</p>
                    <p style="margin:0;font-size:14px;color:#0f172a;line-height:1.5;white-space:pre-line;">{{ $appointment->details }}</p>
                </td>
            </tr>
        @endif
    </table>
@endsection

@section('cta_label', 'Open in admin dashboard')
@section('cta_url', url('/dashboard/v2/appointments/' . $appointment->id))
