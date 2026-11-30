<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ProFavorite;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The pros a pro keeps at hand to refer jobs to: any pro on Hometown found by name, starred or not. */
final class ProFavoritesController extends Controller
{
    /** Pros on Hometown by name, other than the pro's own companies, each saying whether it is a favorite. */
    public function search(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $words = trim(Typed::string($request->query('q')));
        if (mb_strlen($words) < 2) {
            return response()->json(['pros' => []]);
        }

        $companies = $this->others($user)->where('name', 'like', '%'.addcslashes($words, '%_\\').'%')->orderBy('name')->limit(20)->get();

        return response()->json(['pros' => $this->cards($user, $companies->all())]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $companyId = Typed::int($this->validInput($request, ['company_id' => ['required', 'integer']])['company_id'] ?? null);
        $company = $this->others($user)->whereKey($companyId)->first();
        if (! $company instanceof Company) {
            return response()->json(['error' => 'That pro is not on Hometown.'], 404);
        }

        ProFavorite::query()->firstOrCreate(['user_id' => $user->id, 'company_id' => $company->id]);

        return response()->json(['favorite' => true]);
    }

    public function destroy(Request $request, int $companyId): JsonResponse
    {
        ProFavorite::query()->where('user_id', $this->actor($request)->id)->where('company_id', $companyId)->delete();

        return response()->json(['favorite' => false]);
    }

    /**
     * The pro's favorites as referral cards, first in the list whatever the distance.
     *
     * @return list<array{company_id: int, owner_user_id: int, company_name: string, rating: null, earliest_available: null, favorite: true}>
     */
    public static function favoritesOf(User $user): array
    {
        $companies = Company::query()->whereIn('id', ProFavorite::query()->where('user_id', $user->id)->select('company_id'))
            ->where('is_active', true)->whereNotNull('owner_id')->orderBy('name')->get();

        return array_values(array_map(static fn (Company $company): array => [
            'company_id' => $company->id, 'owner_user_id' => Typed::int($company->owner_id), 'company_name' => Typed::string($company->name),
            'rating' => null, 'earliest_available' => null, 'favorite' => true,
        ], $companies->all()));
    }

    /** @return Builder<Company> */
    private function others(User $user): Builder
    {
        return Company::query()->where('is_active', true)->where('is_admin', false)->whereNotNull('owner_id')
            ->whereNotIn('id', $user->companies()->pluck('id')->all());
    }

    /**
     * @param  list<Company>  $companies
     * @return list<array{company_id: int, owner_user_id: int, company_name: string, favorite: bool}>
     */
    private function cards(User $user, array $companies): array
    {
        $favorites = ProFavorite::query()->where('user_id', $user->id)->pluck('company_id')->all();

        return array_map(static fn (Company $company): array => [
            'company_id' => $company->id, 'owner_user_id' => Typed::int($company->owner_id), 'company_name' => Typed::string($company->name),
            'favorite' => in_array($company->id, $favorites, true),
        ], $companies);
    }
}
