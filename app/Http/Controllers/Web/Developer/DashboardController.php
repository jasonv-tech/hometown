<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Platform\ListDeveloperActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Services\Platform\PublicOpening;
use App\Services\Platform\UsageSeries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** The developer portal's home: the last 30 days in four figures and a line, the latest calls and what changed. */
final class DashboardController extends Controller
{
    use ServesTheTenantOwner;

    public function __construct(
        private readonly UsageSeries $usage,
        private readonly ListDeveloperActivityAction $activity,
        private readonly PublicOpening $opening,
    ) {}

    public function show(): View|RedirectResponse
    {
        $tenant = $this->tenant();
        if (! $tenant instanceof ApiTenant) {
            return $this->opening->selfSignup() ? redirect('/portal/developer/signup') : $this->page('developer-dashboard', 'Estimate API', ['tenant' => null, 'supportEmail' => config('mail.support_address')]);
        }

        return $this->page('developer-dashboard', 'Estimate API', [
            'tenant' => $this->summary($tenant),
            'stats' => $this->stats($tenant),
            'recent' => ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->latest('id')->limit(10)->get()->map(static fn (ApiRequest $r): array => self::request($r))->all(),
            'activity' => $this->activity->execute($tenant),
            'host' => config('platform.host'),
            'supportEmail' => config('mail.support_address'),
            'goLive' => $this->goLive($tenant),
        ]);
    }

    /** @return array<string, mixed> */
    public static function request(ApiRequest $r): array
    {
        return [
            'id' => $r->public_id, 'method' => $r->method, 'route' => '/'.$r->route, 'environment' => $r->environment,
            'status' => $r->status_code, 'error_code' => $r->error_code, 'credits' => $r->credits_charged,
            'latency_ms' => $r->latency_ms, 'at' => $r->occurred_at->toIso8601String(),
        ];
    }

    /**
     * What a live key still needs, step by step, while the account has none: null once it has one.
     *
     * @return array<'terms'|'email'|'phone'|'card', bool>|null
     */
    private function goLive(ApiTenant $tenant): ?array
    {
        $owner = Auth::user();
        $hasLive = ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', 'live')->whereNull('revoked_at')->exists();

        return $hasLive || ! $owner instanceof User ? null : $tenant->liveKeySteps($owner);
    }

    /** @return array<string, mixed> */
    private function summary(ApiTenant $tenant): array
    {
        return [
            'id' => $tenant->public_id, 'name' => $tenant->name, 'status' => $tenant->status->value, 'region' => $tenant->region_code,
            'currency' => $tenant->currency, 'locale' => $tenant->locale, 'api_version' => $tenant->api_version?->format('Y-m-d') ?? config('platform.current_version'),
        ];
    }

    /** @return array{calls: int, credits: int, balance: int, errors: int, daily: list<array{day: string, requests: int}>} */
    private function stats(ApiTenant $tenant): array
    {
        $rows = $this->usage->daily($tenant, 'live', now()->subDays(29), now());
        $daily = [];
        foreach ($rows as $row) {
            $daily[$row['day']] = ($daily[$row['day']] ?? 0) + $row['requests'];
        }

        return [
            'calls' => array_sum(array_column($rows, 'requests')),
            'credits' => array_sum(array_column($rows, 'credits')),
            'balance' => $tenant->creditBalance(),
            'errors' => array_sum(array_column($rows, 'errors')),
            'daily' => array_map(static fn (string $day, int $requests): array => ['day' => $day, 'requests' => $requests], array_keys($daily), array_values($daily)),
        ];
    }
}
