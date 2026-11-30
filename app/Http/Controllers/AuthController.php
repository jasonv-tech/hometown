<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\SendEmailCodeAction;
use App\Actions\Auth\StartAccountAction;
use App\Mail\AdminNewContractorMail;
use App\Mail\ContractorPendingReviewMail;
use App\Models\User;
use App\Support\TeamInbox;
use App\Support\Timezone;
use App\Support\Typed;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Sign-in, sign-up and passwords for the app, by token. */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), ['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = User::query()->where('email', $request->string('email')->toString())->where('is_active', true)->first();
        if (! $user instanceof User) {
            // Who tried is kept by IP, for abuse; the address typed is not.
            Log::warning('Login failed: user not found', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            Log::warning('Login failed: invalid password', ['user_id' => $user->id, 'ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if ($user->is_contractor === true && $user->contractor_status === User::CONTRACTOR_STATUS_REJECTED) {
            Log::warning('Login blocked: contractor rejected', ['user_id' => $user->id]);

            return response()->json(['error' => 'Your contractor account has been rejected. Please contact support for more information.', 'code' => 'CONTRACTOR_REJECTED'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $user->load('company.specialtySubtypes.specialty');
        Log::info('Login successful', ['user_id' => $user->id]);

        return response()->json(['user' => $user, 'token' => $token]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'current_password' => ['required', 'string'],
            'new_password' => ['required_without:password', 'string', 'min:8'],
            'password' => ['required_without:new_password', 'string', 'min:8'],
        ]);

        $user = $this->actor($request);
        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Incorrect current password.']]);
        }

        $user->password = Hash::make(Typed::string($request->input('new_password', $request->input('password'))));
        $user->save();

        return response()->json(['message' => 'Password updated successfully.']);
    }

    /**
     * A contractor waits for the team's review: they get an email saying so, and the team gets one to review them.
     * A contractor can also act as a client.
     */
    public function register(Request $request, StartAccountAction $start): JsonResponse
    {
        $this->normalizeEmailInput($request);
        $isContractor = $request->boolean('is_contractor');
        Validator::validate($request->all(), [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email:strict', 'max:50', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'max:50'],
            'is_contractor' => ['boolean'],
            'business_name' => $isContractor ? 'required|string|min:2|max:120' : 'nullable|string|max:120',
        ], [
            'business_name.required' => 'Business name is required for contractors.',
            'business_name.min' => 'Business name must be at least 2 characters.',
            'phone.required' => 'Phone number is required.',
        ]);

        $user = $this->createTheAccount($request, $isContractor, $start);

        try {
            resolve(SendEmailCodeAction::class)->execute($user);
        } catch (Exception $exception) {
            Log::error('Failed to send verification email', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['user' => $user->load(['addresses', 'companies', 'company.specialtySubtypes.specialty']), 'token' => $token], 201);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function logout(Request $request): Response
    {
        $this->actor($request)->currentAccessToken()?->delete();

        return response()->noContent();
    }

    /** The account, its business when it is a pro's, and the notice that a pro waits for review. */
    private function createTheAccount(Request $request, bool $isContractor, StartAccountAction $start): User
    {
        $phone = $request->string('phone')->toString();
        $user = User::query()->create([
            'first_name' => $request->string('first_name')->toString(),
            'last_name' => $request->string('last_name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => Hash::make($request->string('password')->toString()),
            'phone' => $phone,
            'language' => app()->getLocale(),
            'timezone' => Timezone::normalize(Typed::filled($request->input('timezone'))) ?? Timezone::forUser($phone),
            'is_contractor' => $isContractor,
            'is_dual_profile' => $isContractor,
            'contractor_status' => $isContractor ? User::CONTRACTOR_STATUS_PENDING : User::CONTRACTOR_STATUS_APPROVED,
            'is_active' => true,
            'joined_at' => Date::now(),
        ]);
        $start->execute($user, $request->string('business_name')->toString());
        if ($isContractor) {
            $this->announceTheReview($user);
        }

        return $user;
    }

    private function announceTheReview(User $contractor): void
    {
        try {
            Mail::to($contractor->email)->send(new ContractorPendingReviewMail($contractor));
        } catch (Exception $exception) {
            Log::error('Failed to send pending review email', ['user_id' => $contractor->id, 'error' => $exception->getMessage()]);
        }

        foreach (TeamInbox::addresses() as $to) {
            try {
                Mail::to($to)->send(new AdminNewContractorMail($contractor));
            } catch (Exception $e) {
                Log::error('Failed to send admin new-contractor notification', ['contractor_id' => $contractor->id, 'recipient' => $to, 'error' => $e->getMessage()]);
            }
        }
    }
}
