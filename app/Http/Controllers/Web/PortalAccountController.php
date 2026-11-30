<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EquipmentInventory;
use App\Models\Skill;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Models\UserSkill;
use App\Support\ValidInput;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/** A pro's account page: name, email and phone, password, skills with their rates, and the vehicles and tools they bring. */
final class PortalAccountController extends Controller
{
    public function accountManager(Request $request): Factory|View|RedirectResponse
    {
        $user = $this->actor($request);
        // The Company, Skills and Specialty tabs make no sense for a client: they get the client-shaped page.
        if ($user->is_contractor !== true && ! $user->isAdmin()) {
            return to_route('portal.client.account', $request->query());
        }

        return view('web.portal.account', [
            'skills' => $this->skills($user), 'equipment' => $this->equipment($user), 'focus' => $request->string('focus')->toString(),
            'company' => $user->companies()->with('specialtySubtypes.specialty')->first(),
            'specialties' => SpecialtySubtype::query()->with('specialty')->orderBy('name')->get()->map(static fn (SpecialtySubtype $subtype): array => ['id' => $subtype->id, 'name' => $subtype->name, 'specialty' => $subtype->specialty?->name])->all(),
        ]);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $this->normalizeEmailInput($request);
        $fields = ValidInput::of($request->all(), [
            'first_name' => ['sometimes', 'string', 'max:255'], 'last_name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email:strict', 'max:255', 'unique:users,email,'.$user->id], 'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);
        // A new number pauses the texts until it agrees (User::movesTextsWithoutConsent); the page says so.
        $textsWereOn = (bool) $user->sms_notifications;
        foreach ($fields as $field => $value) {
            $user->setAttribute((string) $field, $value);
        }

        $user->save();

        return response()->json(['success' => true, 'user' => $user,
            'message' => $textsWereOn && ! $user->sms_notifications ? 'Saved. Texts are off until you agree to texts on the new number in Notifications.' : null]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        Validator::validate($request->all(), ['current_password' => ['required', 'string'], 'password' => ['required', 'string', 'confirmed', 'min:8']]);
        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->forceFill(['password' => Hash::make($request->string('password')->toString())])->save();

        return response()->json(['success' => true]);
    }

    public function upsertSkill(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        Validator::validate($request->all(), [
            'id' => ['nullable', 'integer'], 'skill_id' => ['nullable', 'integer', 'exists:skills,id'], 'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'], 'experience_level' => ['required', 'in:starter,solid,pro,expert'], 'hourly_rate' => ['required', 'numeric', 'min:0'],
        ]);
        $name = $request->string('name')->toString();
        $skill = $request->filled('skill_id') ? Skill::query()->find($request->integer('skill_id')) : null;
        if (! $skill instanceof Skill || strcasecmp($skill->name, $name) !== 0) {
            $skill = Skill::query()->firstOrCreate(['name' => $name], ['category' => $request->filled('category') ? $request->string('category')->toString() : 'General']);
        }

        $owned = $request->filled('id') ? UserSkill::query()->where('user_id', $user->id)->whereKey($request->integer('id'))->firstOrFail() : new UserSkill(['user_id' => $user->id]);
        $owned->forceFill(['skill_id' => $skill->id, 'experience_level' => $request->string('experience_level')->toString(), 'hourly_rate' => $request->float('hourly_rate')])->save();

        return response()->json(['success' => true, 'skills' => $this->skills($user)]);
    }

    public function deleteSkill(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        UserSkill::query()->where('user_id', $user->id)->whereKey((int) $id)->firstOrFail()->delete();

        return response()->json(['success' => true, 'skills' => $this->skills($user)]);
    }

    public function upsertEquipment(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        Validator::validate($request->all(), [
            'id' => ['nullable', 'integer'], 'type' => ['required', 'in:vehicle,tool'], 'name' => ['nullable', 'string', 'max:255'], 'vehicle_type' => ['nullable', 'string', 'max:255'],
            'make' => ['nullable', 'string', 'max:255'], 'model' => ['nullable', 'string', 'max:255'], 'year' => ['nullable', 'string', 'max:4'],
        ]);
        $item = $request->filled('id') ? EquipmentInventory::query()->where('user_id', $user->id)->whereKey($request->integer('id'))->firstOrFail() : new EquipmentInventory(['user_id' => $user->id]);
        $vehicle = $request->string('type')->toString() === 'vehicle';
        $said = static fn (string $key): ?string => $request->filled($key) ? $request->string($key)->toString() : null;
        $item->forceFill([
            'type' => $vehicle ? 'vehicle' : 'tool',
            'vehicle_type' => $vehicle ? $said('vehicle_type') : null, 'vehicle_make' => $vehicle ? $said('make') : null,
            'vehicle_model' => $vehicle ? $said('model') : null, 'vehicle_year' => $vehicle ? $said('year') : null,
            'tool_name' => $said('name') ?? ($vehicle ? trim(($said('make') ?? '').' '.($said('model') ?? '')) : null),
        ])->save();

        return response()->json(['success' => true, 'equipment' => $this->equipment($user)]);
    }

    public function deleteEquipment(Request $request, string $id): JsonResponse
    {
        $user = $this->actor($request);
        EquipmentInventory::query()->where('user_id', $user->id)->whereKey((int) $id)->firstOrFail()->delete();

        return response()->json(['success' => true, 'equipment' => $this->equipment($user)]);
    }

    /** @return list<array<string, mixed>> */
    private function skills(User $user): array
    {
        return array_values($user->skills()->with('skill')->get()->map(static fn (UserSkill $owned): array => [
            'id' => $owned->id, 'skill_id' => $owned->skill_id, 'name' => $owned->skill->name ?? 'Unknown', 'category' => $owned->skill->category ?? 'General',
            'experience_level' => $owned->experience_level ?? 'starter', 'hourly_rate' => (float) ($owned->hourly_rate ?? 0),
        ])->all());
    }

    /** @return list<array<string, mixed>> */
    private function equipment(User $user): array
    {
        return array_values(EquipmentInventory::query()->where('user_id', $user->id)->get()->map(static function (EquipmentInventory $item): array {
            $name = $item->tool_name;
            if ($item->type === 'vehicle' && in_array($name, [null, ''], true)) {
                $name = trim(($item->vehicle_make ?? '').' '.($item->vehicle_model ?? ''));
                $name = $name !== '' ? $name : 'Vehicle';
            }

            return ['id' => $item->id, 'type' => $item->type, 'vehicle_type' => $item->vehicle_type, 'name' => $name, 'make' => $item->vehicle_make, 'model' => $item->vehicle_model, 'year' => $item->vehicle_year];
        })->all());
    }
}
