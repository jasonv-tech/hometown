<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Bookmark;
use App\Models\Company;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The customer's saved pros, and the pros they have booked lately, to save. */
final class FavoritesController extends Controller
{
    public function index(Request $request): Factory|View
    {
        $userId = $this->actor($request)->id;
        // The jobs done by each pro, counted once for the saved ones and the recent ones alike.
        $jobsDone = Appointment::bookedBy($userId)->where('status', 'completed')->whereNotNull('company_id')->toBase()
            ->selectRaw('company_id, COUNT(*) as total')->groupBy('company_id')->pluck('total', 'company_id');

        $bookmarks = Bookmark::query()->where('user_id', $userId)->where('bookmarkable_type', Company::class)
            ->with(['bookmarkable:id,name,logo_url,brand_color,primary_specialty'])->latest()->get();
        $favorites = [];
        foreach ($bookmarks as $bookmark) {
            $company = $bookmark->bookmarkable;
            if ($company instanceof Company) {
                $favorites[] = [
                    'id' => $bookmark->id,
                    'company' => ['id' => $company->id, 'name' => $company->name, 'logo_url' => $company->logo_url, 'brand_color' => $company->brand_color, 'primary_specialty' => $company->primary_specialty],
                    'jobs_done' => Typed::int($jobsDone[$company->id] ?? 0),
                    'saved_at' => $bookmark->created_at?->toIso8601String(),
                ];
            }
        }

        $saved = array_map(static fn (array $favorite): int => $favorite['company']['id'], $favorites);
        $recent = Appointment::bookedBy($userId)->whereNotNull('company_id')->with(['company:id,name,logo_url,primary_specialty'])->orderByDesc('updated_at')->get()
            ->map(static fn (Appointment $job): ?Company => $job->company)->filter()->unique('id')->values();

        return view('web.portal.client.v2.favorites', [
            'favorites' => collect($favorites),
            'recentContractors' => $recent->map(static fn (Company $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'logo_url' => $c->logo_url,
                'primary_specialty' => $c->primary_specialty,
                'is_favorite' => in_array($c->id, $saved, true),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Validator::validate($request->all(), ['company_id' => ['required', 'integer', 'exists:companies,id']]);
        $bookmark = Bookmark::query()->firstOrCreate(['user_id' => $this->actor($request)->id, 'bookmarkable_type' => Company::class, 'bookmarkable_id' => $request->integer('company_id')]);

        return response()->json(['success' => true, 'id' => $bookmark->id]);
    }

    public function destroy(Request $request, int $companyId): JsonResponse
    {
        Bookmark::query()->where('user_id', $this->actor($request)->id)->where('bookmarkable_type', Company::class)->where('bookmarkable_id', $companyId)->delete();

        return response()->json(['success' => true]);
    }
}
