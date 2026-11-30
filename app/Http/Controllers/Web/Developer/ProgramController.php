<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Developers\ProvisionSandboxAction;
use App\Enums\Developers\DeveloperStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Developers\DeveloperAccount;
use App\Models\Developers\PluginReviewNote;
use App\Models\Developers\PluginSubmission;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** The developer program in the portal: the versions sent for review with the team's notes, and the sandbox. */
final class ProgramController extends Controller
{
    use ServesTheTenantOwner;

    public function submissions(): View
    {
        $developer = $this->developer();

        return $this->page('developer-submissions', 'Submissions', [
            'submissions' => $developer instanceof DeveloperAccount ? $developer->submissions()->with(['plugin:id,slug', 'notes' => static fn (QueryBuilder $q): QueryBuilder => $q->where('visibility', 'developer')])->latest('id')->get()
                ->map(static fn (PluginSubmission $submission): array => [
                    'id' => 'sub_'.$submission->id, 'plugin' => $submission->plugin?->slug, 'version' => $submission->version, 'status' => $submission->status->value,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(), 'sla_due_at' => $submission->sla_due_at?->toIso8601String(),
                    'notes' => $submission->notes->map(static fn (PluginReviewNote $note): string => $note->body)->values()->all(),
                ])->values()->all() : [],
            'developer' => $developer instanceof DeveloperAccount,
        ]);
    }

    public function sandbox(): View
    {
        $developer = $this->developer();

        return $this->page('developer-sandbox', 'Sandbox', [
            'developer' => $developer instanceof DeveloperAccount,
            'sandbox' => $developer?->sandbox_company_id === null ? null : ['expires_on' => $developer->sandbox_expires_at?->toDateString()],
        ]);
    }

    /** Makes the sandbox, or gives it as many days again; the test key shows once, when the sandbox is new. */
    public function provision(ProvisionSandboxAction $provision): JsonResponse
    {
        $developer = $this->developer();
        if (! $developer instanceof DeveloperAccount || $developer->status !== DeveloperStatus::Active) {
            return response()->json(['message' => 'Only an active developer account has a sandbox.'], 403);
        }

        $made = $provision->execute($developer);

        return response()->json(['expires_on' => $developer->refresh()->sandbox_expires_at?->toDateString(), 'secret' => $made['secret']], 201, ['Cache-Control' => 'no-store']);
    }

    private function developer(): ?DeveloperAccount
    {
        return DeveloperAccount::query()->where('api_tenant_id', $this->tenantOrFail()->id)->first();
    }
}
