<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a job was called off, kept on the appointment. The emails read it to say who cancelled, the panel shows it to the
 * team, and a job the platform cancelled because it was left open can still be closed and rated. A cancellation with no reason is
 * one from before reasons were kept: nobody is named for it.
 */
enum CancellationReason: string
{
    /** The pro called it off before the visit. */
    case ProCancelled = 'pro_cancelled';
    case CustomerCancelled = 'customer_cancelled';
    case CustomerSaysItDidNotHappen = 'customer_says_it_did_not_happen';
    case ProSaysItDidNotHappen = 'pro_says_it_did_not_happen';
    case AccountDeleted = 'account_deleted';
    /** Nobody marked it done after the stale-job warnings, so the platform cancelled it. */
    case LeftOpen = 'auto_cancelled_inactivity';
    /** The conversation went quiet before the booking was confirmed. */
    case ConversationWentQuiet = 'auto_cancelled_conversation_inactive';
    case TeamCancelled = 'team_cancelled';
    case TeamDeclined = 'team_declined';
    /** The team took a visit whose hour had passed off the calendar: it didn't happen. */
    case TeamSaysItDidNotHappen = 'team_says_it_did_not_happen';

    /** The customer called it off, or said it didn't happen: they were answered where they said it. */
    public function saidByTheCustomer(): bool
    {
        return in_array($this, [self::CustomerCancelled, self::CustomerSaysItDidNotHappen], true);
    }

    /** Whoever said so, the visit didn't happen: every notice says it was taken off the calendar, none that it was cancelled. */
    public function meansItDidNotHappen(): bool
    {
        return in_array($this, [self::CustomerSaysItDidNotHappen, self::ProSaysItDidNotHappen, self::TeamSaysItDidNotHappen], true);
    }
}
