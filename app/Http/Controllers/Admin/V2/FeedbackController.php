<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\FeedbackReport;
use App\Models\User;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What people send from "Send feedback" in the app: the team reads it, notes what it did, and moves it to resolved. */
final class FeedbackController extends Controller
{
    private const array STATUSES = ['open', 'reviewing', 'resolved'];

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->string('status')->toString() : null;
        $reports = FeedbackReport::query()->when($status !== null, static fn (QueryBuilder $query): QueryBuilder => $query->where('status', $status))
            ->with('user:id,first_name,last_name,email')->latest()->limit(200)->get();

        return Inertia::render('feedback/index', [
            'status' => $status,
            'counts' => FeedbackReport::query()->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status'),
            'reports' => $reports->map(static fn (FeedbackReport $report): array => [
                'id' => $report->id, 'role' => $report->role, 'type' => $report->type, 'message' => $report->message,
                'status' => $report->status, 'admin_notes' => $report->admin_notes, 'has_screenshot' => $report->screenshot_path !== null,
                'app_version' => $report->app_version, 'platform' => $report->platform, 'created_at' => $report->created_at?->toIso8601String(),
                'user' => $report->user instanceof User ? ['name' => trim($report->user->first_name.' '.$report->user->last_name), 'email' => $report->user->email] : null,
            ])->values()->all(),
        ]);
    }

    public function update(Request $request, FeedbackReport $feedback): RedirectResponse
    {
        $feedback->update(ValidInput::of($request->all(), [
            'status' => ['sometimes', 'in:'.implode(',', self::STATUSES)],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]));

        return back()->with('success', 'Feedback updated.');
    }

    public function screenshot(FeedbackReport $feedback): StreamedResponse
    {
        abort_if($feedback->screenshot_path === null || ! Storage::disk('local')->exists($feedback->screenshot_path), 404);

        return Storage::disk('local')->response($feedback->screenshot_path);
    }
}
