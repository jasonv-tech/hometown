<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\User;
use App\Services\SetupProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SetupProgressRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dual_profile_in_contractor_mode_gets_contractor_checklist_anywhere(): void
    {
        $user = $this->user([
            'is_contractor' => true,
            'is_dual_profile' => true,
            'active_profile' => 'contractor',
        ]);

        // The account page URL does not start with portal/contractor, yet the
        // contractor checklist must show because the user is in contractor mode.
        $this->get('/portal/account');
        $result = resolve(SetupProgressService::class)->for($user);

        $this->assertSame('contractor', $result['role']);
        $this->assertSame(7, $result['total']);
        // Verifying comes first: until then Homie does not book the pro and invites stay closed.
        $this->assertSame('verification', data_get(data_get($result, 'items'), '0.key'));
        $this->assertContains('company-profile', array_column($result['items'], 'key'));
    }

    public function test_dual_profile_in_client_mode_gets_client_checklist(): void
    {
        $user = $this->user([
            'is_contractor' => true,
            'is_dual_profile' => true,
            'active_profile' => 'client',
        ]);

        $result = resolve(SetupProgressService::class)->for($user);

        $this->assertSame('client', $result['role']);
        $this->assertSame(5, $result['total']);
        $this->assertContains('invite-friend', array_column($result['items'], 'key'));
    }

    public function test_single_profile_contractor_is_always_contractor(): void
    {
        $user = $this->user(['is_contractor' => true, 'is_dual_profile' => false]);

        $this->assertSame('contractor', resolve(SetupProgressService::class)->for($user)['role']);
    }

    /**
     * @param  array<string, bool>|array<string, string>  $attrs
     */
    private function user(array $attrs): User
    {
        return User::create(array_merge([
            'first_name' => 'Dual',
            'last_name' => 'Profile',
            'email' => uniqid('d').'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ], $attrs));
    }
}
