<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Developers\ReviewSubmissionAction;
use App\Enums\Developers\DeveloperStatus;
use App\Enums\Developers\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Developers\DeveloperAccount;
use App\Models\Developers\PluginSubmission;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The developer program from the team's side: the accounts, their share, and the submissions waiting for review. */
final class DevelopersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('developers/index', [
            'developers' => DeveloperAccount::query()->latest('id')->limit(200)->get()->map(static fn (DeveloperAccount $developer): array => [
                'id' => $developer->id, 'public_id' => $developer->public_id, 'name' => $developer->name, 'email' => $developer->contact_email,
                'status' => $developer->status->value, 'share_bps' => $developer->revenue_share_bps, 'waived_until' => $developer->share_waived_until?->toDateString(),
                'connect' => $developer->stripe_connect_account_id !== null,
            ])->values()->all(),
            'submissions' => PluginSubmission::query()->with('plugin:id,slug')->whereIn('status', [SubmissionStatus::Submitted, SubmissionStatus::InReview])->oldest('sla_due_at')->get()
                ->map(static fn (PluginSubmission $submission): array => [
                    'id' => $submission->id, 'plugin' => $submission->plugin?->slug, 'version' => $submission->version, 'status' => $submission->status->value,
                    'sla_due_at' => $submission->sla_due_at?->toIso8601String(), 'scopes' => (array) ($submission->manifest['scopes'] ?? []),
                ])->values()->all(),
        ]);
    }

    public function update(Request $request, DeveloperAccount $developer): RedirectResponse
    {
        $data = ValidInput::of($request->all(), ['status' => ['required', Rule::enum(DeveloperStatus::class)], 'share_bps' => ['required', 'integer', 'min:0', 'max:5000']]);
        $developer->forceFill(['status' => ($data['status'] ?? null), 'revenue_share_bps' => ($data['share_bps'] ?? null)])->save();

        return back()->with('success', "{$developer->name} saved.");
    }

    public function review(Request $request, PluginSubmission $submission, ReviewSubmissionAction $review): RedirectResponse
    {
        $data = ValidInput::of($request->all(), ['answer' => ['required', Rule::in([SubmissionStatus::Approved->value, SubmissionStatus::ChangesRequested->value, SubmissionStatus::Rejected->value])], 'note' => ['nullable', 'string', 'max:5000']]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $answered = $review->execute($submission, $user, SubmissionStatus::from(Typed::string($data['answer'] ?? null)), Typed::stringOrNull($data['note'] ?? null));

        return back()->with('success', 'The submission is '.str_replace('_', ' ', $answered->status->value).'.');
    }
}
