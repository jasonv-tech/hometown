<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $invoice->number }}</title>
@php
    $company = $invoice->company;
    $brand = $company && $company->brand_color ? $company->brand_color : '#111827';
    $logoPath = null;
    if ($company && $company->logo_url) {
        $candidate = public_path(ltrim($company->logo_url, '/'));
        if (is_file($candidate)) {
            $logoPath = $candidate;
        }
    }
    $logoDataUri = null;
    if ($logoPath) {
        $mime = mime_content_type($logoPath) ?: 'image/png';
        $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
    }
    $fmt = fn ($v) => '$' . number_format((float) $v, 2);
    // The day where the business is: a due date is kept as 11:59 PM Central, already the next day in UTC.
    $day = fn ($at) => $at ? $at->copy()->setTimezone(\App\Support\Timezone::BUSINESS)->format('M j, Y') : '—';
@endphp
<style>
  @page { margin: 32px 40px 40px; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #111827; margin: 0; padding: 0; }
  .brand-bar { border-top: 4px solid {{ $brand }}; padding-top: 20px; }
  .row { display: block; }
  .row::after { content: ''; display: block; clear: both; }
  .col-left { float: left; width: 55%; }
  .col-right { float: right; width: 40%; text-align: right; }
  h1 { font-size: 22pt; margin: 0 0 4px; letter-spacing: -0.3px; color: #111827; }
  h2 { font-size: 13pt; margin: 0 0 2px; color: {{ $brand }}; }
  .muted { color: #6b7280; font-size: 9pt; }
  .tiny { color: #9ca3af; font-size: 8.5pt; }
  .logo { max-height: 64px; max-width: 200px; }
  .status { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 9pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; }
  .status-paid { background: #d1fae5; color: #065f46; }
  .status-issued { background: #dbeafe; color: #1e40af; }
  .status-void { background: #fee2e2; color: #991b1b; }
  .status-draft { background: #f3f4f6; color: #374151; }

  .card { margin-top: 22px; }
  .card-title { font-size: 8.5pt; color: #9ca3af; text-transform: uppercase; letter-spacing: 1.2px; font-weight: 700; margin-bottom: 6px; }
  .card strong { color: #111827; font-size: 11pt; }

  table.items { width: 100%; border-collapse: collapse; margin-top: 28px; }
  table.items th {
    background: #f9fafb;
    text-align: left;
    font-size: 8.5pt;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    padding: 10px 12px;
    border-bottom: 2px solid {{ $brand }};
  }
  table.items td {
    padding: 12px;
    border-bottom: 1px solid #f3f4f6;
    font-size: 10.5pt;
    vertical-align: top;
  }
  table.items td.num, table.items th.num { text-align: right; }

  .totals { width: 280px; margin-left: auto; margin-top: 16px; }
  .totals td { padding: 6px 0; font-size: 10.5pt; }
  .totals td.label { color: #6b7280; }
  .totals td.value { text-align: right; }
  .totals tr.grand td { font-size: 13pt; font-weight: 700; padding-top: 10px; border-top: 2px solid #111827; color: #111827; }
  .totals tr.grand td.value { color: {{ $brand }}; }

  .footer {
    margin-top: 40px;
    padding-top: 18px;
    border-top: 1px solid #e5e7eb;
    font-size: 9pt;
    color: #6b7280;
    line-height: 1.55;
  }
  .footer strong { color: #111827; }
  .footer .split { display: block; }
  .notes-box {
    background: #fafafa;
    border-left: 3px solid {{ $brand }};
    padding: 12px 14px;
    margin-top: 20px;
    border-radius: 0 6px 6px 0;
  }
  .notes-box .card-title { margin-bottom: 4px; }
</style>
</head>
<body>

<div class="brand-bar">
  <div class="row">
    <div class="col-left">
      @if($logoDataUri)
        <img class="logo" src="{{ $logoDataUri }}" alt="{{ $company?->name }}">
      @else
        <h2>{{ $company?->name ?? 'Invoice' }}</h2>
      @endif
    </div>
    <div class="col-right">
      <h1>Invoice</h1>
      <div class="muted"><strong style="color:#111827;">{{ $invoice->number }}</strong></div>
      <div class="tiny">{{ $day($invoice->issued_at) }}</div>
      <div style="margin-top:6px;">
        <span class="status status-{{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span>
      </div>
    </div>
  </div>
</div>

<div class="row card">
  <div class="col-left">
    <div class="card-title">From</div>
    <strong>{{ $company?->name ?? 'Contractor' }}</strong>
    @if($company?->business_address)<div class="muted">{{ $company->business_address }}</div>@endif
    @if($company?->service_area)<div class="muted">ZIP {{ $company->service_area }}</div>@endif
    @if($company?->business_email)<div class="muted">{{ $company->business_email }}</div>@endif
    @if($company?->business_phone)<div class="muted">{{ $company->business_phone }}</div>@endif
    @if($company?->website)<div class="muted">{{ $company->website }}</div>@endif
    @if($company?->tax_id)<div class="muted">Tax ID: {{ $company->tax_id }}</div>@endif
  </div>

  @if($invoice->user)
  <div class="col-right" style="text-align:left;">
    <div class="card-title">Billed to</div>
    <strong>{{ trim(($invoice->user->first_name ?? '') . ' ' . ($invoice->user->last_name ?? '')) }}</strong>
    @if($invoice->user->email)<div class="muted">{{ $invoice->user->email }}</div>@endif
    @if($invoice->user->phone)<div class="muted">{{ $invoice->user->phone }}</div>@endif
  </div>
  @endif
</div>

<div class="row card">
  <div class="col-left">
    <div class="card-title">Issued</div>
    <strong>{{ $day($invoice->issued_at) }}</strong>
  </div>
  <div class="col-right" style="text-align:left;">
    <div class="card-title">{{ $invoice->status === 'paid' ? 'Paid on' : 'Due by' }}</div>
    <strong>
      @if($invoice->status === 'paid')
        {{ $day($invoice->paid_at) }}
      @else
        {{ $day($invoice->due_at) }}
      @endif
    </strong>
  </div>
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:56%;">Description</th>
      <th class="num" style="width:12%;">Qty</th>
      <th class="num" style="width:16%;">Unit price</th>
      <th class="num" style="width:16%;">Amount</th>
    </tr>
  </thead>
  <tbody>
    @foreach($invoice->items as $item)
      <tr>
        <td>{{ $item->description }}</td>
        <td class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
        <td class="num">{{ $fmt($item->unit_price) }}</td>
        <td class="num">{{ $fmt($item->amount) }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<table class="totals">
  <tr>
    <td class="label">Subtotal</td>
    <td class="value">{{ $fmt($invoice->subtotal) }}</td>
  </tr>
  @if((float) $invoice->tax > 0)
    <tr>
      <td class="label">Tax</td>
      <td class="value">{{ $fmt($invoice->tax) }}</td>
    </tr>
  @endif
  <tr class="grand">
    <td>Total</td>
    <td class="value">{{ $fmt($invoice->total) }} {{ $invoice->currency }}</td>
  </tr>
</table>

@if($invoice->notes)
  <div class="notes-box">
    <div class="card-title">Notes</div>
    {{ $invoice->notes }}
  </div>
@endif

<div class="footer">
  @if($company?->invoice_footer)
    <span class="split">{{ $company->invoice_footer }}</span>
  @endif
  <span class="split">
    @if($company?->name)Thank you for choosing <strong>{{ $company->name }}</strong>.
    @else Thank you for your business.@endif
  </span>
</div>

</body>
</html>
