@component('mail::message')
# You have a new job referral

**{{ $fromName }}** just passed a job to you.

**Service:** {{ $serviceTitle }}
**Scheduled:** {{ $scheduledAt }}
@if($commissionPct > 0)
**Commission offered:** {{ $commissionPct }}%
@endif
@if($expiresAt)
**Expires:** {{ $expiresAt }}
@endif

@if($reason)
**Note from {{ $fromName }}:** _{{ $reason }}_
@endif

@component('mail::button', ['url' => $reviewUrl])
Review and accept
@endcomponent

If you accept, the job moves to your portal. If you can’t take it, let {{ $fromName }} know so they can pass it to another pro.

Thanks,
{{ config('app.name') }}
@endcomponent
