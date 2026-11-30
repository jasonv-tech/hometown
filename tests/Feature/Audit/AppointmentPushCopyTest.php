<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\Copy\AppointmentPushCopy;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

/** Each appointment push must say what happened, not "there's an update". */
final class AppointmentPushCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_one_hour_warning_says_the_job_is_about_to_start(): void
    {
        [$title, $body] = $this->copyFor(AppointmentNotifier::TYPE_HOUR_BEFORE_REMINDER);

        $this->assertStringContainsString('hour', strtolower(Typed::string($title)));
        $this->assertNotSame('Appointment update', $title);
        $this->assertStringContainsString('Punch list unit 82', Typed::string($body));
    }

    /**
     * The regression guard: anything sendToUser() can emit must have its own
     * words. Without this, renaming a constant silently mutes a push again.
     */
    public function test_every_push_the_service_sends_has_its_own_copy(): void
    {
        $source = file_get_contents(
            (string) new ReflectionClass(AppointmentNotifier::class)->getFileName()
        );

        preg_match_all("/sendToUser\([^,]+,\s*self::(TYPE_\w+)/", (string) $source, $m);
        $sent = array_unique($m[1]);
        $this->assertNotEmpty($sent, 'Expected to find pushes being sent.');

        $generic = 'Appointment update';
        $fellThrough = [];

        foreach ($sent as $constant) {
            $value = AppointmentNotifier::{$constant};
            [$title] = $this->copyFor(Typed::string($value));
            if ($title === $generic) {
                $fellThrough[] = $constant." ('".Typed::string($value)."')";
            }
        }

        $this->assertSame([], $fellThrough,
            'These pushes fall back to the generic copy: '.implode(', ', $fellThrough));
    }

    public function test_an_unknown_type_still_degrades_to_the_generic_copy(): void
    {
        [$title] = $this->copyFor('something_we_never_defined');

        $this->assertSame('Appointment update', $title);
    }

    /** @return array{string, string} */
    private function copyFor(string $type): array
    {
        $user = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('u').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Delta Home Services']);
        $appointment = Appointment::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'service_title' => 'Punch list unit 82',
            'scheduled_at' => now()->addHour(),
            'status' => 'scheduled',
        ]);

        return AppointmentPushCopy::for($type, $appointment, $user);
    }
}
