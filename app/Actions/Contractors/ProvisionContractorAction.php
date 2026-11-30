<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Mail\AdminNewContractorMail;
use App\Mail\ContractorPendingReviewMail;
use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserQuest;
use App\Models\UserRank;
use App\Support\TeamInbox;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class ProvisionContractorAction
{
    public function execute(User $user, ?string $businessName = null, string $onboardingType = 'initial'): Company
    {
        $companyName = trim((string) $businessName);
        if ($companyName === '') {
            $companyName = (Typed::filled(trim(($user->first_name ?? '').' '.($user->last_name ?? ''))) ?? 'My Business');
        }

        $company = DB::transaction(function () use ($user, $companyName, $onboardingType): Company {
            $user->is_contractor = true;
            $user->is_dual_profile = true;
            $user->active_profile = 'contractor';
            $user->contractor_status = User::CONTRACTOR_STATUS_PENDING;
            $user->save();

            $company = $user->companies()->first() ?? Company::create([
                'owner_id' => $user->id,
                'name' => $companyName,
                'service_area' => null,
                'service_radius_km' => 10,
                'is_active' => false,
            ]);

            self::startTheGame($user, $onboardingType);

            return $company;
        });

        self::tellEveryone($user);

        return $company;
    }

    /** Their onboarding, rank, level and quests, each created once. */
    private static function startTheGame(User $user, string $onboardingType): void
    {
        OnboardingProgress::firstOrCreate(
            ['user_id' => $user->id, 'profile_type' => 'contractor'],
            [
                'onboarding_type' => $onboardingType,
                'current_screen' => 0,
                'founding_progress' => 0,
                'is_completed' => false,
            ],
        );

        UserRank::firstOrCreate(
            ['user_id' => $user->id],
            [
                'rank' => 'INITIATE',
                'rank_level' => 1,
                'total_earnings' => 0,
                'jobs_completed' => 0,
                'homie_message' => "Let's see what you've got.",
            ],
        );

        UserProgress::firstOrCreate(
            ['user_id' => $user->id],
            ['level' => 1, 'xp' => 0, 'xp_to_next_level' => 100],
        );

        foreach (QuestDefinition::all() as $questDef) {
            UserQuest::firstOrCreate(
                ['user_id' => $user->id, 'quest_definition_id' => $questDef->id],
                [
                    'status' => $questDef->category === 'onboarding' ? 'in_progress' : 'locked',
                    'progress' => 0,
                ],
            );
        }
    }

    /** The pro hears they are pending review, and the team that someone signed up; a failed email is only logged. */
    private static function tellEveryone(User $user): void
    {
        if ($user->hasDeliverableEmail()) {
            try {
                Mail::to($user->email)->send(new ContractorPendingReviewMail($user));
            } catch (Throwable $e) {
                Log::error('Failed to send pending review email', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $recipients = TeamInbox::addresses();
        foreach ($recipients as $to) {
            try {
                Mail::to($to)->send(new AdminNewContractorMail($user));
            } catch (Throwable $e) {
                Log::error('Failed to send admin new-contractor notification', [
                    'contractor_id' => $user->id,
                    'recipient' => $to,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
