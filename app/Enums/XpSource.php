<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Canonical list of reasons that can grant (or deduct) contractor XP. The `default()` amount is used when the caller
 * doesn't override it. Persisted as string in `user_xp_entries.source`.
 */
enum XpSource: string
{
    case JobCompleted = 'job.completed';
    case QuickAccept = 'job.quick_accept';
    case FiveStarReview = 'review.5_star';
    case FourStarReview = 'review.4_star';
    case ThreeStarReview = 'review.3_star';
    case OneTwoStarReview = 'review.1_2_star';
    case InvoicePaidQuick = 'invoice.paid_within_48h';
    case ReferralPassed = 'referral.passed';
    case ReferralClaimed = 'referral.claimed';
    case ReferralMatched = 'referral.matched';
    case FriendSignup = 'network.friend_signup';
    case FriendFirstJob = 'network.friend_first_job';
    case ConnectionAccepted = 'network.connection_accepted';
    case QuestCompleted = 'quest.completed';
    case BadgeAwarded = 'badge.awarded';
    case OnboardingCompleted = 'onboarding.completed';

    /**
     * Default XP amount for this source. Callers can override when needed
     * (for example, quest XP comes from the quest definition).
     */
    public function defaultAmount(): int
    {
        return match ($this) {
            self::JobCompleted => 50,
            self::QuickAccept => 15,
            self::FiveStarReview => 50,
            self::FourStarReview => 25,
            self::ThreeStarReview => 5,
            self::OneTwoStarReview => -20,
            self::InvoicePaidQuick => 20,
            self::ReferralPassed => 10,
            self::ReferralClaimed => 25,
            self::ReferralMatched => 15,
            self::FriendSignup => 50,
            self::FriendFirstJob => 100,
            self::ConnectionAccepted => 10,
            self::QuestCompleted => 0,
            self::BadgeAwarded => 0,
            self::OnboardingCompleted => 500,
        };
    }

    /**
     * Short English label used in XP-gain toasts and timeline entries.
     */
    public function label(): string
    {
        return match ($this) {
            self::JobCompleted => 'Job completed',
            self::QuickAccept => 'Quick accept',
            self::FiveStarReview => '5-star review',
            self::FourStarReview => '4-star review',
            self::ThreeStarReview => '3-star review',
            self::OneTwoStarReview => 'Low-star review',
            self::InvoicePaidQuick => 'Invoice paid within 48h',
            self::ReferralPassed => 'Job passed',
            self::ReferralClaimed => 'Referral claimed',
            self::ReferralMatched => 'Referral matched',
            self::FriendSignup => 'Friend signed up',
            self::FriendFirstJob => 'Friend completed first job',
            self::ConnectionAccepted => 'Connection accepted',
            self::QuestCompleted => 'Quest completed',
            self::BadgeAwarded => 'Badge awarded',
            self::OnboardingCompleted => 'Onboarding complete',
        };
    }
}
