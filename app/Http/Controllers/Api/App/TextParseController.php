<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Contracts\Ai\AiTaskContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Text the app sends to come back as form fields. The contractor reviews and edits before saving, so a partial result
 * is still returned, and none at all comes back as null.
 */
class TextParseController extends Controller
{
    public function __construct(private readonly AiTaskContract $tasks) {}

    /** POST /api/jobs/parse-text: a message the contractor received, as the New Job form's service, address, contact and schedule. */
    public function job(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'text' => ['required', 'string', 'max:8000'],
            // The caller's current local time so relative dates resolve.
            'now' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json(['data' => $this->tasks->run(AiTaskContract::JOB_PARSE_TEXT, ['text' => $request->string('text')->toString(), 'now' => $request->input('now')])]);
    }

    /** POST /api/receipts/parse: a receipt's OCR text as vendor, total, date, category and lines; the photo stays on the phone. */
    public function receipt(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'text' => ['required', 'string', 'max:8000'],
        ]);

        return response()->json(['data' => $this->tasks->run(AiTaskContract::RECEIPT_PARSE, ['text' => $request->string('text')->toString()])]);
    }
}
