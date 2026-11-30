<?php

declare(strict_types=1);

namespace Tests\Feature\Contractor;

use App\Actions\Network\AcceptConnectionAction;
use App\Actions\Network\InviteContractorAction;
use App\Models\ContractorConnection;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NetworkConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invite_creates_pending_connection(): void
    {
        $a = $this->makeUser(['is_contractor' => true]);
        $b = $this->makeUser(['is_contractor' => true]);

        $connection = resolve(InviteContractorAction::class)->execute([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
            'via' => 'directory',
        ]);

        $this->assertSame(ContractorConnection::STATUS_PENDING, $connection->status);
        $this->assertSame($a->id, $connection->user_id);
        $this->assertSame($b->id, $connection->connected_user_id);
    }

    public function test_accept_creates_reciprocal_connection(): void
    {
        $a = $this->makeUser(['is_contractor' => true]);
        $b = $this->makeUser(['is_contractor' => true]);

        $pending = resolve(InviteContractorAction::class)->execute([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
        ]);

        resolve(AcceptConnectionAction::class)->execute($pending);

        $this->assertSame(ContractorConnection::STATUS_ACCEPTED, $pending->refresh()->status);

        $reciprocal = ContractorConnection::where('user_id', $b->id)
            ->where('connected_user_id', $a->id)
            ->first();

        $this->assertNotNull($reciprocal);
        $this->assertSame(ContractorConnection::STATUS_ACCEPTED, $reciprocal->status);
    }

    public function test_policy_allows_only_invitee_to_accept(): void
    {
        $a = $this->makeUser(['is_contractor' => true]);
        $b = $this->makeUser(['is_contractor' => true]);
        $c = $this->makeUser(['is_contractor' => true]);

        $pending = resolve(InviteContractorAction::class)->execute([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
        ]);

        $this->assertTrue($b->can('accept', $pending));
        $this->assertFalse($a->can('accept', $pending));
        $this->assertFalse($c->can('accept', $pending));
    }

    public function test_duplicate_invite_updates_existing_connection(): void
    {
        $a = $this->makeUser(['is_contractor' => true]);
        $b = $this->makeUser(['is_contractor' => true]);

        resolve(InviteContractorAction::class)->execute([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
            'via' => 'directory',
        ]);

        resolve(InviteContractorAction::class)->execute([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
            'via' => 'retry',
        ]);

        $this->assertSame(1, ContractorConnection::where([
            'user_id' => $a->id,
            'connected_user_id' => $b->id,
        ])->count());
    }

    /**
     * @param  array<string, bool>  $attrs
     */
    private function makeUser(array $attrs = []): User
    {
        static $seq = 0;
        $seq = Typed::int($seq) + 1;

        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User'.$seq,
            'email' => 'net'.$seq.'@example.test',
            'password' => bcrypt('password'),
            'language' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
            'is_active' => true,
            'is_contractor' => false,
            'active_profile' => 'client',
        ], $attrs));
    }
}
