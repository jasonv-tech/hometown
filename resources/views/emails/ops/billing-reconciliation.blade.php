@if ($check === 'meter')
<p>For {{ $day }}, what Stripe's meter counted differs from what the ledger charged by more than the tolerance. Stripe bills from the meter, so these customers would be billed a different amount from what the ledger charged.</p>
<table cellpadding="4">
<tr><th align="left">Billing customer</th><th align="right">Ledger</th><th align="right">Meter</th><th align="right">Not sent</th></tr>
@foreach ($gaps as $gap)
<tr><td>{{ $gap['customer'] }}</td><td align="right">{{ number_format((int) $gap['expected']) }}</td><td align="right">{{ number_format((int) $gap['metered']) }}</td><td align="right">{{ $gap['unsent'] }}</td></tr>
@endforeach
</table>
<p>Charges not sent go out on the next run while they are under 20 hours old; older ones need a manual meter event in Stripe.</p>
@else
<p>The credit ledger does not add up: what left the lots should equal what the ledger charged or expired plus the open holds.</p>
@if (count($gaps) > 0)
<table cellpadding="4">
<tr><th align="left">Billing customer</th><th align="left">Environment</th><th align="right">Out of lots</th><th align="right">Ledger</th><th align="right">Open holds</th></tr>
@foreach ($gaps as $gap)
<tr><td>{{ $gap['customer'] }}</td><td>{{ $gap['environment'] }}</td><td align="right">{{ number_format((int) $gap['lots']) }}</td><td align="right">{{ number_format((int) $gap['ledger']) }}</td><td align="right">{{ number_format((int) $gap['holds']) }}</td></tr>
@endforeach
</table>
@endif
@if ($staleHolds > 0)
<p>Open holds older than three minutes: {{ $staleHolds }}. platform:release-stale-holds gives them back every five minutes; if they stay, a worker is stuck.</p>
@endif
@endif
