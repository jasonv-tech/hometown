<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function complete(Request $request): JsonResponse
    {
        $validated = ValidInput::of($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'service_area' => ['required', 'string', 'max:20'],
            'service_radius_km' => ['required', 'numeric', 'min:1', 'max:500'],
            'hourly_rate' => ['required', 'numeric', 'min:1', 'max:9999'],
            'specialties' => ['array', 'min:1'],
            'specialties.*' => ['integer', 'exists:specialty_subtypes,id'],
            // Optional business / fiscal fields
            'tax_id' => ['nullable', 'string', 'max:64'],
            'business_phone' => ['nullable', 'string', 'max:40'],
            'business_email' => ['nullable', 'email', 'max:191'],
            'website' => ['nullable', 'string', 'max:191'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'invoice_footer' => ['nullable', 'string', 'max:2000'],
            'brand_color' => ['nullable', 'string', 'max:7'],
        ]);

        $user = $this->actor($request);
        $assignable = [
            'name' => ($validated['name'] ?? null),
            'service_area' => ($validated['service_area'] ?? null),
            'service_radius_km' => ($validated['service_radius_km'] ?? null),
            'hourly_rate' => ($validated['hourly_rate'] ?? null),
            'tax_id' => $validated['tax_id'] ?? null,
            'business_phone' => $validated['business_phone'] ?? null,
            'business_email' => $validated['business_email'] ?? null,
            'website' => $validated['website'] ?? null,
            'business_address' => $validated['business_address'] ?? null,
            'invoice_footer' => $validated['invoice_footer'] ?? null,
            'brand_color' => $validated['brand_color'] ?? null,
        ];

        $company = $this->companyWith($user, $assignable, $validated);

        // Relación de especialidades
        $company->specialtySubtypes()->sync(array_map(Typed::int(...), Typed::list($request->input('specialties'))));

        $this->finishOnboarding($user);

        $user->load('company.specialtySubtypes.specialty');

        return response()->json([
            'company' => $company->fresh('specialtySubtypes.specialty'),
            'user' => $user,
            'message' => 'Company profile saved successfully.',
        ]);
    }

    /**
     * The pro's business with the profile filled in, switched on, or made when there is none.
     *
     * @param  array{name: mixed, service_area: mixed, service_radius_km: mixed, hourly_rate: mixed, tax_id: mixed, business_phone: mixed, business_email: mixed, website: mixed, business_address: mixed, invoice_footer: mixed, brand_color: mixed}  $assignable
     * @param  array<string, mixed>  $validated
     */
    private function companyWith(User $user, array $assignable, array $validated): Company
    {
        $company = $user->companies()->first();
        if ($company !== null) {
            $company->fill($assignable);
            if (! $company->is_active) {
                $company->is_active = true;
            }

            $company->save();
        } else {
            $company = $user->companies()->create(array_merge($assignable, [
                'zipcode' => ($validated['service_area'] ?? null),
                'is_active' => true,
            ]));
        }

        return $company;
    }

    /** A finished profile closes the onboarding. */
    private function finishOnboarding(User $user): void
    {
        // Mark contractor onboarding as complete if it exists
        // This allows dual-profile users who completed the simplified app onboarding
        // to switch between profiles
        $contractorOnboarding = OnboardingProgress::where('user_id', $user->id)
            ->where('profile_type', 'contractor')
            ->first();

        if (($contractorOnboarding !== null) && ! $contractorOnboarding->is_completed) {
            $contractorOnboarding->is_completed = true;
            $contractorOnboarding->completed_at = now();
            $contractorOnboarding->save();
        }
    }
}
