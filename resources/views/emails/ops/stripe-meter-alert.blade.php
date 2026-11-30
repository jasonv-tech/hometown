<p>Stripe reported <strong>{{ $eventType }}</strong> (event <code>{{ $eventId }}</code>): usage sent to a meter was not counted, so credits sold through it may be off.</p>
<p>Look the event up in the Stripe dashboard under Workbench, then compare <code>meter_batches</code> with the meter's summaries before the nightly reconciliation runs.</p>
