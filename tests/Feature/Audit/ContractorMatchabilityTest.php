<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Mail\ContractorCompleteProfileMail;
use App\Models\Company;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Services\ContractorMatchability;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The approval guard and the "finish your profile" email must read the same list, or the email asks a contractor for
 * something they already have. Owen Harlan had a business name but no service area, ZIP, trade or verified email;
 * the email he'd get must name those four and not his business name.
 */
final class ContractorMatchabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_what_is_actually_missing(): void
    {
        $missing = resolve(ContractorMatchability::class)->missingLabels($this->contractor());

        $this->assertContains('Your service area', $missing);
        $this->assertContains('Your ZIP code', $missing);
        $this->assertContains('At least one trade or specialty', $missing);
        $this->assertContains('A verified email address', $missing);
        $this->assertNotContains('Your business name', $missing, 'It has a real business name.');
    }

    public function test_a_complete_profile_has_no_gaps(): void
    {
        $user = $this->contractor(
            ['email_verified_at' => now()],
            ['service_area' => 'Gulfport, MS', 'latitude' => 30.36, 'longitude' => -89.09],
        );
        $trade = SpecialtySubtype::first() ?? SpecialtySubtype::create([
            'specialty_id' => Specialty::create(['name' => 'Landscaping', 'slug' => 'landscaping-'.uniqid()])->id,
            'name' => 'Lawn care',
        ]);
        $user->companies()->where('is_admin', false)->firstOrFail()->specialtySubtypes()->attach($trade->id);

        $this->assertSame([], resolve(ContractorMatchability::class)->gaps($this->reloaded($user)));
    }

    public function test_the_email_renders_in_the_branded_layout(): void
    {
        $html = new ContractorCompleteProfileMail($this->contractor())->render();

        $this->assertStringContainsString('Your service area', $html);
        $this->assertStringContainsString('A verified email address', $html);
        $this->assertStringNotContainsString('Your business name', $html);
        // The shared master layout wraps every branded email.
        $this->assertStringContainsString('Finish your profile', $html);
    }

    /**
     * @param  array<string, CarbonInterface>  $userAttrs
     * @param  array<string, string|float>  $companyAttrs
     */
    private function contractor(array $userAttrs = [], array $companyAttrs = []): User
    {
        $user = User::create(array_merge([
            'first_name' => 'Owen', 'last_name' => 'Harlan',
            'email' => uniqid('c').'@example.test',
            'password' => bcrypt('x'), 'is_active' => false, 'is_contractor' => true,
            'email_verified_at' => null,
        ], $userAttrs));

        Company::create(array_merge([
            'owner_id' => $user->id, 'name' => 'Harlan Home Repair LLC',
            'is_admin' => false, 'is_active' => false,
            'service_area' => null, 'latitude' => null, 'longitude' => null,
        ], $companyAttrs));

        return $this->reloaded($user);
    }
}
