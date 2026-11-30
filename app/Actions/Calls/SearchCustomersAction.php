<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\User;
use App\Support\PhoneShapes;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;

/**
 * Multi-field customer search for the Call Panel. Matches name, email,
 * or any common phone shape. Returns a small list the rep can click to
 * attach the call to an existing account.
 */
final readonly class SearchCustomersAction
{
    /** @return list<array{id: int, first_name: string|null, last_name: string|null, email: string|null, phone: string|null, label: string}> */
    public function execute(string $q, int $limit = 6): array
    {
        $q = trim($q);
        $limit = max(1, min(10, $limit));

        if (strlen($q) < 2) {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $q) ?? '';
        $hasDigits = strlen($digits) >= 3;

        $query = User::query()
            ->withoutTrashed()
            ->where('is_contractor', false)
            ->where(static function (Builder $sub) use ($q, $digits, $hasDigits): void {
                $like = "%{$q}%";
                $sub->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhereRaw('LOWER(CONCAT(first_name, " ", last_name)) LIKE ?', [strtolower("%{$q}%")])
                    ->orWhere('email', 'like', $like);

                if ($hasDigits) {
                    // Probe common phone shapes plus a digit-only LIKE so the search
                    // match rows regardless of formatting in the DB.
                    foreach (PhoneShapes::of($q) as $candidate) {
                        $sub->orWhere('phone', $candidate);
                    }

                    $sub->orWhere('phone', 'like', "%{$digits}%");
                }
            })
            ->limit($limit)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone']);

        return array_values($query
            ->map(static fn (User $u): array => [
                'id' => $u->id,
                'first_name' => $u->first_name,
                'last_name' => $u->last_name,
                'email' => $u->email,
                'phone' => $u->phone,
                'label' => (Typed::filled(trim("{$u->first_name} {$u->last_name}")) ?? $u->email ?? 'User'),
            ])
            ->all());
    }
}
