<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Contractors\AddContractorAction;
use App\Actions\Entitlements\AdminPlan;
use App\Actions\Entitlements\FeatureSwitch;
use App\Http\Controllers\Controller;
use App\Http\Support\FeatureChecklist;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** What a pro's account has: the plan the team gives, each panel and feature switched one by one, and new pros. */
final class ContractorFeaturesController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('contractors/create', [
            'groups' => resolve(FeatureChecklist::class)->template(),
            'plans' => array_keys(AdminPlan::BUNDLES),
            'by_plan' => FeatureChecklist::byPlan(),
        ]);
    }

    public function store(Request $request, AddContractorAction $add): RedirectResponse
    {
        $data = $this->validInput($request, [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:strict', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'plan' => ['required', Rule::in(array_keys(AdminPlan::BUNDLES))],
            'off' => ['array'],
            'off.*' => ['string', Rule::in(FeatureChecklist::keys())],
            'on' => ['array'],
            'on.*' => ['string', Rule::in(FeatureChecklist::keys())],
        ]);

        $company = $add->execute([
            'first_name' => Typed::string($data['first_name']),
            'last_name' => Typed::string($data['last_name']),
            'email' => Typed::string($data['email']),
            'phone' => Typed::filled($data['phone'] ?? null),
            'business_name' => Typed::string($data['business_name']),
            'plan' => Typed::string($data['plan']),
        ], self::keysIn($data['off'] ?? []), self::keysIn($data['on'] ?? []), $this->actor($request));

        return to_route('admin.v2.contractors.show', $company->owner_id)
            ->with('success', "{$company->name} is in. We emailed the owner a link to set a password.");
    }

    public function switch(Request $request, User $contractor, FeatureSwitch $switch): RedirectResponse
    {
        abort_unless($contractor->is_contractor === true, 404);
        $data = $this->validInput($request, [
            'feature' => ['required', 'string', Rule::in(FeatureChecklist::keys())],
            'state' => ['required', Rule::in([FeatureSwitch::ON, FeatureSwitch::OFF, FeatureSwitch::PLAN])],
        ]);
        $switch->set($contractor, Typed::string($data['feature']), Typed::string($data['state']), $this->actor($request));

        return back();
    }

    public function plan(Request $request, User $contractor, AdminPlan $plans): RedirectResponse
    {
        abort_unless($contractor->is_contractor === true, 404);
        $data = $this->validInput($request, [
            'plan' => ['required', Rule::in(array_keys(AdminPlan::BUNDLES))],
        ]);
        $plans->set($contractor, Typed::string($data['plan']), $this->actor($request));

        return back()->with('success', 'Plan changed.');
    }

    /** @return list<string> */
    private static function keysIn(mixed $list): array
    {
        return array_values(array_map(Typed::string(...), Typed::list($list)));
    }
}
