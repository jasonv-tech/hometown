<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The trades pros can offer, each with its services and how many pros offer it. */
class ServiceController extends Controller
{
    public function index(): Response
    {
        // A pro offers a trade through a service of it they chose (user_skills).
        $pros = DB::table('user_skills')
            ->join('specialty_subtypes', 'specialty_subtypes.id', '=', 'user_skills.specialty_subtype_id')
            ->groupBy('specialty_subtypes.specialty_id')
            ->select('specialty_subtypes.specialty_id', DB::raw('COUNT(DISTINCT user_skills.user_id) as pros'))
            ->pluck('pros', 'specialty_id');

        $specialties = Specialty::with('subtypes:id,specialty_id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Specialty $specialty): array => [
                'id' => $specialty->id,
                'name' => $specialty->name,
                'pros' => Typed::int($pros[$specialty->id] ?? 0),
                'subtypes' => $specialty->subtypes->sortBy('name')->map(fn (SpecialtySubtype $subtype): array => ['id' => $subtype->id, 'name' => $subtype->name])->values(),
            ]);

        return Inertia::render('services/index', ['specialties' => $specialties]);
    }
}
