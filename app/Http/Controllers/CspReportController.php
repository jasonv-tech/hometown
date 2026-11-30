<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

final class CspReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->json()->all() !== [] ? $request->json()->all() : $request->all();

        Log::channel(config('logging.channels.csp') !== [] ? 'csp' : 'stack')->info('csp-violation', [
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
            'report' => $payload,
        ]);

        return response()->noContent();
    }
}
