<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Services\Platform\UsageSeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Calls per day, route and key for a date range of up to 90 days, as a chart, a table or a CSV file. */
final class UsageController extends Controller
{
    use ServesTheTenantOwner;

    private const int MAX_DAYS = 90;

    public function __construct(private readonly UsageSeries $usage) {}

    public function show(): View
    {
        $tenant = $this->tenantOrFail();

        return $this->page('developer-usage', 'Usage', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name],
            'from' => now()->subDays(29)->toDateString(),
            'to' => now()->toDateString(),
            'maxDays' => self::MAX_DAYS,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$environment, $from, $to] = $this->range($request);

        return response()->json(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'environment' => $environment, 'rows' => $this->usage->daily($this->tenantOrFail(), $environment, $from, $to)]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$environment, $from, $to] = $this->range($request);
        $rows = $this->usage->daily($this->tenantOrFail(), $environment, $from, $to);
        $name = "usage-{$environment}-{$from->toDateString()}-{$to->toDateString()}.csv";

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['day', 'route', 'key', 'key_name', 'requests', 'errors', 'credits'], escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_values($row), escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon} */
    private function range(Request $request): array
    {
        Validator::validate($request->all(), [
            'environment' => ['required', 'in:live,test'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = Date::createFromFormat('Y-m-d', $request->string('from')->toString());
        $to = Date::createFromFormat('Y-m-d', $request->string('to')->toString());
        if (! $from instanceof Carbon || ! $to instanceof Carbon) {
            throw ValidationException::withMessages(['from' => __('developer.usage_from')]);
        }

        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => __('developer.usage_range', ['days' => self::MAX_DAYS])]);
        }

        return [$request->string('environment')->toString(), $from, $to];
    }
}
