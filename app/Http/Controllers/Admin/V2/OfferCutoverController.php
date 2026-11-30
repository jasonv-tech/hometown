<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Entitlements\ListWhoLosesAccessAction;
use App\Http\Controllers\Controller;
use App\Support\Offer;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Who keeps what when the giveaway ends, inside the offer notices page, and the same list as a CSV. */
final class OfferCutoverController extends Controller
{
    public function index(ListWhoLosesAccessAction $fates): Response
    {
        $list = $fates->execute();

        return Inertia::render('offer-notices/cutover', [
            'ends_on' => Offer::freeUntil()?->toDateString(),
            'counts' => array_count_values(array_column($list, 'keeps')) + ['workforce' => 0, 'pro' => 0, 'free' => 0],
            'pros' => array_slice($list, 0, 200),
            'total' => count($list),
        ]);
    }

    public function csv(ListWhoLosesAccessAction $fates): StreamedResponse
    {
        $list = $fates->execute();

        return response()->streamDownload(static function () use ($list): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['id', 'name', 'email', 'keeps', 'source', 'until'], escape: '');
            foreach ($list as $fate) {
                fputcsv($out, [$fate['id'], $fate['name'], $fate['email'], $fate['keeps'], $fate['source'] ?? '', $fate['until'] ?? ''], escape: '');
            }

            fclose($out);
        }, 'cutover-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }
}
