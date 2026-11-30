<p>{{ $newFailures }} job(s) failed since the last check. {{ $total }} in <code>failed_jobs</code> now.</p>
<ul>
@foreach ($failures as $failure)
    <li><code>{{ $failure['uuid'] }}</code> on <strong>{{ $failure['queue'] }}</strong> at {{ $failure['failed_at'] }}: {{ $failure['error'] }}</li>
@endforeach
</ul>
<p>Inspect with <code>php artisan queue:failed</code>; retry one with <code>php artisan queue:retry {uuid}</code>.</p>
