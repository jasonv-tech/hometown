<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Article;
use App\Models\Listing;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Backs the CommandPalette remote search, the topbar search box, and the
 * Call Panel service-type combobox.
 */
class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q', '')->toString());
        $limit = min(10, max(1, $request->integer('limit', 5)));

        if (strlen($q) < 2) {
            return response()->json(['groups' => []]);
        }

        $like = "%{$q}%";

        [$users, $appointments, $listings] = $this->matches($like, $limit);

        $articles = Article::query()
            ->with('category:id,slug,title')
            ->where(function (Builder $sub) use ($like): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('excerpt', 'like', $like);
            })
            ->limit($limit)
            ->get()
            ->map(fn (Article $a): array => [
                'id' => "article:{$a->id}",
                'label' => $a->title,
                'hint' => $a->category?->title,
                'group' => 'Help articles',
                'href' => "/dashboard/v2/help/{$a->id}/edit",
            ]);

        return response()->json([
            'groups' => collect([...$users, ...$appointments, ...$listings, ...$articles])
                ->groupBy('group')
                ->map(fn (mixed $items, int|string $group): array => ['group' => $group, 'items' => $items->values()])
                ->values(),
        ]);
    }

    public function serviceTypes(Request $request): JsonResponse
    {
        $q = strtolower(trim($request->string('q', '')->toString()));

        $items = Cache::remember('admin-v2:service-types', 300, function () {
            if (! class_exists(SpecialtySubtype::class)) {
                return [];
            }

            return SpecialtySubtype::query()
                ->orderBy('name')
                ->get(['id', 'name', 'tags'])
                ->map(fn (SpecialtySubtype $s): array => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'tags' => is_array($s->tags) ? $s->tags : [],
                ])
                ->values()
                ->all();
        });

        if ($q !== '') {
            $items = array_values(array_filter($items, static fn (array $item): bool => str_contains(strtolower(Typed::string($item['name'])), $q)
                || array_any($item['tags'], static fn (mixed $tag): bool => str_contains(strtolower(Typed::string($tag)), $q))));
        }

        return response()->json(['data' => array_slice($items, 0, 25)]);
    }

    /**
     * The users, jobs and listings that match.
     *
     * @param  non-falsy-string  $like
     * @param  int<1, 10>  $limit
     * @return array{Collection<int, array{id: lowercase-string&non-falsy-string, label: string, hint: string, group: 'Contractors'|'Users', href: lowercase-string&non-falsy-string}>, Collection<int, array{id: lowercase-string&non-falsy-string, label: non-falsy-string, hint: string, group: 'Appointments', href: lowercase-string&non-falsy-string}>, Collection<int, array{id: lowercase-string&non-falsy-string, label: string, group: 'Listings', href: '/dashboard/v2/listings'}>}
     */
    private function matches(string $like, int $limit): array
    {
        $users = $this->usersMatching($like, $limit);

        $appointments = Appointment::query()
            ->with(['user:id,first_name,last_name', 'listing:id,title'])
            ->whereHas('user', fn (Builder $sub): Builder => $sub->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like))
            ->orWhereHas('listing', fn (Builder $sub): Builder => $sub->where('title', 'like', $like))
            ->limit($limit)
            ->get()
            ->map(fn (Appointment $a): array => [
                'id' => "appointment:{$a->id}",
                'label' => "#{$a->id} · ".($a->listing->title ?? 'Appointment'),
                'hint' => trim(($a->user->first_name ?? '').' '.($a->user->last_name ?? '')),
                'group' => 'Appointments',
                'href' => "/dashboard/v2/appointments/{$a->id}",
            ]);

        $listings = Listing::query()
            ->where('title', 'like', $like)
            ->limit($limit)
            ->get(['id', 'title'])
            ->map(fn (Listing $l): array => [
                'id' => "listing:{$l->id}",
                'label' => $l->title,
                'group' => 'Listings',
                'href' => '/dashboard/v2/listings',
            ]);

        return [$users, $appointments, $listings];
    }

    /**
     * People whose name, email or phone matches, each linked to their page.
     *
     * @param  non-falsy-string  $like
     * @param  int<1, 10>  $limit
     * @return Collection<int, array{id: lowercase-string&non-falsy-string, label: string, hint: string, group: 'Contractors'|'Users', href: lowercase-string&non-falsy-string}>
     */
    private function usersMatching(string $like, int $limit): Collection
    {
        return User::query()
            ->where(function (Builder $sub) use ($like): void {
                $sub->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            })
            ->limit($limit)
            ->get(['id', 'first_name', 'last_name', 'email', 'is_contractor'])
            ->map(fn (User $u): array => [
                'id' => "user:{$u->id}",
                'label' => (Typed::filled(trim("{$u->first_name} {$u->last_name}")) ?? $u->email),
                'hint' => $u->email,
                'group' => $u->is_contractor === true ? 'Contractors' : 'Users',
                'href' => $u->is_contractor === true
                    ? "/dashboard/v2/contractors/{$u->id}"
                    : "/dashboard/v2/users/{$u->id}",
            ]);
    }
}
