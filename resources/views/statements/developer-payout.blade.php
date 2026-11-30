<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Statement {{ $payout->period_start->format('F Y') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        td { padding: 6px 0; border-bottom: 1px solid #ddd; }
        td.amount { text-align: right; }
        .total td { font-weight: bold; border-bottom: none; }
    </style>
</head>
<body>
    <h1>Hometown Workforce, LLC</h1>
    <p>Statement for {{ $developer->name }} ({{ $developer->public_id }}), {{ $payout->period_start->format('F j') }} to {{ $payout->period_end->format('F j, Y') }}</p>
    @php($money = static fn (int $cents): string => '$'.number_format($cents / 100, 2))
    <table>
        <tr><td>Sales</td><td class="amount">{{ $money($payout->gross_cents) }}</td></tr>
        <tr><td>Refunds</td><td class="amount">-{{ $money($payout->refunds_cents) }}</td></tr>
        <tr><td>Store fees</td><td class="amount">-{{ $money($payout->store_fees_cents) }}</td></tr>
        <tr><td>Net</td><td class="amount">{{ $money($payout->net_cents) }}</td></tr>
        <tr><td>Hometown's share ({{ number_format($payout->share_bps / 100, 1) }} %)</td><td class="amount">-{{ $money(intdiv(max(0, $payout->net_cents) * $payout->share_bps, 10000)) }}</td></tr>
        @if ($carried > 0)
            <tr><td>Carried from earlier months</td><td class="amount">{{ $money($carried) }}</td></tr>
        @endif
        <tr class="total"><td>{{ $payout->status === 'paid' ? 'Paid' : 'Carried to next month' }}</td><td class="amount">{{ $money($payout->amount_cents) }}</td></tr>
    </table>
    @if ($payout->status !== 'paid')
        <p>Payouts are sent once they reach $100.00 and a Stripe account is connected.</p>
    @endif
</body>
</html>
