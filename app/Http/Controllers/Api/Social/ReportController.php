<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumTopic;
use App\Models\Moderation\ContentReport;
use App\Models\Social\FeedPost;
use App\Models\Social\PostComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    private const array REPORTABLE_MAP = [
        'feed_post' => FeedPost::class,
        'post_comment' => PostComment::class,
        'forum_topic' => ForumTopic::class,
        'forum_post' => ForumPost::class,
        'user' => User::class,
    ];

    public function store(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'reportable_kind' => 'required|in:'.implode(',', array_keys(self::REPORTABLE_MAP)),
            'reportable_id' => ['required', 'integer'],
            'reason_code' => ['required', 'in:spam,harassment,hate,sexual,violence,misinformation,scam,intellectual_property,other'],
            'details' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ]);

        $type = self::REPORTABLE_MAP[$request->string('reportable_kind')->toString()] ?? abort(422);
        $id = $request->integer('reportable_id');
        $reporter = $this->actor($request);

        $report = DB::transaction(fn (): ContentReport => ContentReport::firstOrCreate([
            'reporter_id' => $reporter->id,
            'reportable_type' => $type,
            'reportable_id' => $id,
            'status' => ContentReport::STATUS_OPEN,
        ], [
            'reason_code' => $request->input('reason_code'),
            'details' => $request->input('details'),
            'is_anonymous' => $request->boolean('is_anonymous', true),
        ]));

        // Auto-flag content if N distinct reporters within window
        $autoFlagCount = (int) config('moderation.reports.auto_flag_count', 3);
        $window = now()->subHours((int) config('moderation.reports.report_window_hours', 24));

        $count = ContentReport::query()
            ->where('reportable_type', $type)
            ->where('reportable_id', $id)
            ->where('created_at', '>=', $window)
            ->distinct('reporter_id')
            ->count('reporter_id');

        if ($count >= $autoFlagCount) {
            $content = $type::find($id);
            if (($content !== null) && method_exists($content, 'markFlagged')) {
                $content->markFlagged('community_reports_threshold');
            }
        }

        return response()->json(['ok' => true, 'report' => $report], 201);
    }
}
