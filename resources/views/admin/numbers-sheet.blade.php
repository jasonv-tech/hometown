{{-- Hometown in numbers, on one page to print or save as a PDF (Jason's accelerator, Nov 2026). The Hometown palette:
     the logo's gold on ink and white, neutral greys, no cream or brown. Every figure comes from HometownNumbers. --}}
@php
    $money = static fn (float $v): string => '$'.number_format($v, 0);
    $int = static fn (int $v): string => number_format($v);
    $years = $n['signups']['by_year'];
    $peak = max([1, ...array_map(static fn (array $y): int => $y['pros'] + $y['customers'], $years)]);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="robots" content="noindex">
<title>Hometown in numbers · {{ $n['as_of'] }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #171717; --ink-2: #404040; --muted: #737373; --line: #e5e5e5; --paper: #ffffff; --wash: #f5f5f5;
    --gold: #e2b93b; --gold-ink: #8a6a12;
  }
  * { box-sizing: border-box; }
  html { background: #e5e5e5; }
  body { margin: 0; font-family: 'IBM Plex Sans', Arial, Helvetica, sans-serif; color: var(--ink); background: #e5e5e5; -webkit-font-smoothing: antialiased; }
  .bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 12px; justify-content: center; align-items: center; padding: 12px 16px; background: var(--ink); }
  .bar a, .bar button { font: 600 14px/1 'IBM Plex Sans', Arial, sans-serif; border-radius: 4px; padding: 10px 16px; cursor: pointer; text-decoration: none; }
  .bar button { background: var(--gold); color: var(--ink); border: 0; }
  .bar a { color: #fff; border: 1px solid #525252; }
  .bar button:focus-visible, .bar a:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
  .sheet { width: 8.5in; max-width: 100%; margin: 24px auto 48px; background: var(--paper); box-shadow: 0 1px 2px rgba(0,0,0,.08), 0 8px 32px rgba(0,0,0,.08); }
  .head { background: var(--ink); color: #fff; padding: 28px 40px 24px; border-bottom: 6px solid var(--gold); display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; }
  .brand { font-weight: 700; letter-spacing: 2px; font-size: 15px; }
  .brand span { color: var(--gold); }
  .head h1 { margin: 10px 0 0; font-size: 34px; line-height: 1.1; font-weight: 700; letter-spacing: -0.01em; text-wrap: balance; }
  .asof { font-family: 'IBM Plex Mono', Menlo, monospace; font-size: 11px; letter-spacing: 1.6px; text-transform: uppercase; color: #d4d4d4; white-space: nowrap; }
  .body { padding: 28px 40px 32px; }
  .lead { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid var(--line); }
  .lead > div { padding: 18px 18px 16px; border-left: 1px solid var(--line); }
  .lead > div:first-child { border-left: 0; }
  .big { font-size: 34px; font-weight: 700; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; line-height: 1.05; }
  .label { margin-top: 6px; font-size: 13px; color: var(--ink-2); line-height: 1.4; }
  .label strong { color: var(--ink); font-weight: 600; }
  section { margin-top: 26px; break-inside: avoid; }
  h2 { margin: 0 0 12px; font-family: 'IBM Plex Mono', Menlo, monospace; font-size: 11px; font-weight: 600; letter-spacing: 1.6px; text-transform: uppercase; color: var(--ink); display: flex; align-items: center; gap: 10px; }
  h2::before { content: ''; width: 18px; height: 3px; background: var(--gold); }
  .row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; border-top: 1px solid var(--line); }
  .row > div { padding: 12px 14px 0 0; }
  .fig { font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
  .note { margin: 10px 0 0; font-size: 13px; line-height: 1.55; color: var(--ink-2); max-width: 64ch; }
  .years { display: grid; gap: 7px; }
  .yr { display: grid; grid-template-columns: 44px 1fr 92px; align-items: center; gap: 12px; font-size: 13px; }
  .yr b { font-family: 'IBM Plex Mono', Menlo, monospace; font-weight: 600; font-size: 12px; }
  .track { height: 14px; background: var(--wash); display: flex; }
  .track i { display: block; height: 100%; }
  .track .p { background: var(--ink); }
  .track .c { background: var(--gold); }
  .yr span { text-align: right; font-variant-numeric: tabular-nums; color: var(--ink-2); }
  .key { display: flex; gap: 18px; margin-top: 10px; font-size: 12px; color: var(--ink-2); }
  .key i { display: inline-block; width: 10px; height: 10px; margin-right: 6px; vertical-align: -1px; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; }
  .foot { margin-top: 28px; padding-top: 14px; border-top: 1px solid var(--line); font-size: 11.5px; line-height: 1.55; color: var(--muted); }
  @media (max-width: 760px) {
    .sheet { margin: 0; box-shadow: none; }
    .head { padding: 22px 16px 18px; flex-direction: column; align-items: flex-start; }
    .head h1 { font-size: 28px; }
    .body { padding: 22px 16px 26px; }
    .lead, .row { grid-template-columns: repeat(2, 1fr); }
    .lead > div:nth-child(3) { border-left: 0; }
    .lead > div:nth-child(n+3) { border-top: 1px solid var(--line); }
    .row > div { padding-bottom: 12px; }
    .two { grid-template-columns: 1fr; gap: 0; }
    .big { font-size: 28px; }
  }
  @page { size: letter; margin: 0.4in; }
  @media print {
    html, body { background: #fff; }
    .bar { display: none; }
    .sheet { width: auto; margin: 0; box-shadow: none; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  }
</style>
</head>
<body>
<div class="bar">
  <button type="button" id="print">Print or save as PDF</button>
  <a href="{{ url('/dashboard/v2/numbers') }}">Back to the panel</a>
</div>

<main class="sheet">
  <header class="head">
    <div>
      <div class="brand">HOMETOWN <span>WORKFORCE</span></div>
      <h1>Hometown in numbers</h1>
    </div>
    <div class="asof">As of {{ $n['as_of'] }}</div>
  </header>

  <div class="body">
    <div class="lead">
      <div><div class="big">{{ $int($n['signups']['total']) }}</div><div class="label"><strong>Signups</strong> since {{ $n['signups']['since'] ?? 'the start' }}</div></div>
      <div><div class="big">{{ $int($n['signups']['states']) }}</div><div class="label"><strong>States</strong> with people on Hometown</div></div>
      <div><div class="big">{{ $int($n['pros']['verified']) }}</div><div class="label"><strong>Verified pros</strong>, checked by the team</div></div>
      <div><div class="big">{{ $money($n['work']['priced_value']) }}</div><div class="label"><strong>Jobs priced</strong> in the app</div></div>
    </div>

    <section>
      <h2>Signups by year</h2>
      <div class="years">
        @foreach ($years as $y)
          @php $total = $y['pros'] + $y['customers']; @endphp
          <div class="yr">
            <b>{{ $y['year'] }}</b>
            <div class="track" role="img" aria-label="{{ $y['year'] }}: {{ $y['pros'] }} pros and {{ $y['customers'] }} customers">
              <i class="p" style="width:{{ round($y['pros'] / $peak * 100, 2) }}%"></i><i class="c" style="width:{{ round($y['customers'] / $peak * 100, 2) }}%"></i>
            </div>
            <span>{{ $int($total) }} · {{ $int($y['pros']) }} pros</span>
          </div>
        @endforeach
      </div>
      <div class="key"><span><i style="background:var(--ink)"></i>Pros</span><span><i style="background:var(--gold)"></i>Customers</span></div>
      <p class="note">{{ $int($n['signups']['pros']) }} pros and {{ $int($n['signups']['customers']) }} customers. {{ $int($n['signups']['old_site']) }} signed up on the first site (2021 to 2025) and {{ $int($n['signups']['new_site']) }} on the new one, which opened in October 2025.</p>
    </section>

    <div class="two">
      <section>
        <h2>Pros</h2>
        <div class="row">
          <div><div class="fig">{{ $int($n['pros']['total']) }}</div><div class="label">Pro accounts</div></div>
          <div><div class="fig">{{ $int($n['pros']['verified_since_august']) }}</div><div class="label">Verified since August</div></div>
          <div><div class="fig">{{ $int($n['pros']['active_30_days']) }}</div><div class="label">In the app, last 30 days</div></div>
          <div><div class="fig">{{ $int($n['pros']['active_7_days']) }}</div><div class="label">In the app, last 7 days</div></div>
        </div>
      </section>

      <section>
        <h2>Work in the app</h2>
        <div class="row">
          <div><div class="fig">{{ $int($n['work']['jobs']) }}</div><div class="label">Jobs booked</div></div>
          <div><div class="fig">{{ $int($n['work']['completed']) }}</div><div class="label">Completed</div></div>
          <div><div class="fig">{{ $money($n['work']['completed_value']) }}</div><div class="label">Completed work</div></div>
          <div><div class="fig">{{ $int($n['work']['pros_with_jobs']) }}</div><div class="label">Pros with jobs</div></div>
        </div>
        @if ($n['work']['past_due'] > 0)
          <p class="note">{{ $int($n['work']['past_due']) }} more jobs ({{ $money($n['work']['past_due_value']) }}) are past their date and waiting for the pro to close them.</p>
        @endif
      </section>
    </div>

    <div class="two">
      <section>
        <h2>Customers asking for work</h2>
        <div class="row">
          <div><div class="fig">{{ $int($n['requests']['requests']) }}</div><div class="label">Requests</div></div>
          <div><div class="fig">{{ $int($n['requests']['customers']) }}</div><div class="label">Customers</div></div>
          <div><div class="fig">{{ $int($n['requests']['booked_by_ai']) }}</div><div class="label">Booked by the AI</div></div>
          <div><div class="fig">{{ $int($n['requests']['expired_without_a_pro']) }}</div><div class="label">Expired, no pro took it</div></div>
        </div>
      </section>

      <section>
        <h2>What the AI handled</h2>
        <div class="row">
          <div><div class="fig">{{ $int($n['ai']['text_conversations']) }}</div><div class="label">Text conversations</div></div>
          <div><div class="fig">{{ $int($n['ai']['text_replies']) }}</div><div class="label">Texts it answered</div></div>
          <div><div class="fig">{{ $int($n['ai']['app_chats']) }}</div><div class="label">Chats with signed-in customers</div></div>
          <div><div class="fig">{{ $int($n['ai']['booked_by_ai']) }}</div><div class="label">Jobs it booked by itself</div></div>
        </div>
      </section>
    </div>

    <p class="foot">Every figure counts real accounts and real records. Left out: the test accounts Google Play creates for every Android release, test and team accounts, and chats from website visitors who never signed in, since most of those come from search-engine robots.</p>
  </div>
</main>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
  document.getElementById('print').addEventListener('click', function () { window.print(); });
</script>
</body>
</html>
