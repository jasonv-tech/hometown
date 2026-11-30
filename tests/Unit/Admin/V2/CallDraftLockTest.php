<?php

declare(strict_types=1);

namespace Tests\Unit\Admin\V2;

use App\Models\CallDraft;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * Pure unit tests for the lock helpers on CallDraft, no DB, no factories. Regression guard against the Phase 1 audit
 * finding about concurrent reps.
 */
final class CallDraftLockTest extends TestCase
{
    public function test_unlocked_draft_is_not_locked_by_anyone(): void
    {
        $draft = new CallDraft(['rep_user_id' => 10]);
        $this->assertFalse($draft->isLockedByAnotherUser(99));
    }

    public function test_same_user_is_not_locked_out_of_own_claim(): void
    {
        $draft = new CallDraft;
        $draft->locked_by_user_id = 42;
        $draft->locked_at = Date::now();

        $this->assertFalse($draft->isLockedByAnotherUser(42));
    }

    public function test_other_user_is_locked_out_during_ttl(): void
    {
        $draft = new CallDraft;
        $draft->locked_by_user_id = 42;
        $draft->locked_at = Date::now()->subMinutes(5);

        $this->assertTrue($draft->isLockedByAnotherUser(99));
    }

    public function test_expired_lock_is_reclaimable(): void
    {
        $draft = new CallDraft;
        $draft->locked_by_user_id = 42;
        // past 15 min TTL
        $draft->locked_at = Date::now()->subMinutes(30);

        $this->assertFalse($draft->isLockedByAnotherUser(99));
    }
}
