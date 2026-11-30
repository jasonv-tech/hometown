<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientAddressController extends Controller
{
    public function index(Request $request): Response
    {
        // Production stores legacy `User` (no namespace) alongside the new
        // `App\Models\User` FQCN, so both are accepted, plus the lowercase morph
        // alias that newer code uses.
        $userTypes = [User::class, 'User', 'user'];

        $q = trim($request->string('q', '')->toString());

        $addresses = Address::query()
            ->whereIn('addressable_type', $userTypes)
            ->with(['addressable' => function (QueryBuilder $q): void {
                $q->select('id', 'first_name', 'last_name', 'email');
            }])
            // A street, a city, a ZIP, or the customer's name or email.
            ->when($q !== '', fn (QueryBuilder $query): QueryBuilder => $query->where(fn (QueryBuilder $match): QueryBuilder => $match
                ->where('line1', 'like', "%{$q}%")
                ->orWhere('city', 'like', "%{$q}%")
                ->orWhere('zipcode', 'like', "%{$q}%")
                ->orWhereIn('addressable_id', User::query()
                    ->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->select('id'))))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('client-addresses/index', [
            'addresses' => [
                'data' => $addresses->items(),
                'meta' => [
                    'current_page' => $addresses->currentPage(),
                    'last_page' => $addresses->lastPage(),
                    'per_page' => $addresses->perPage(),
                    'total' => $addresses->total(),
                ],
            ],
        ]);
    }
}
