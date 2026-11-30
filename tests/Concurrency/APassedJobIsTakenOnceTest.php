<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Referrals\AcceptReferralAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Two pros answer the same passed job at once. AcceptReferralAction locks the referral before it checks that it is
 * still open, so the second pro waits and cannot take a job the first one already took. More in
 * docs/internal/audit/APassedJobIsTakenOnceTest.md.
 */
final class APassedJobIsTakenOnceTest extends ConcurrencyTestCase
{
    public function test_a_second_pro_waits_between_the_first_ones_check_and_take(): void
    {
        Mail::fake();
        [$first, $second, $job, $referral] = $this->aReferralOpenToTwo();
        $accept = resolve(AcceptReferralAction::class);
        $default = DB::getDefaultConnection();
        $secondWaited = null;

        // The second pro is put right after the first one's read of the referral, before its write.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($referral, $second, $accept, $default, &$secondWaited): void {
            if ($secondWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `job_referrals`')) {
                return;
            }

            $secondWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                DB::connection(self::OTHER)->transaction(fn (): JobReferral => $accept->execute(JobReferral::findOrFail($referral->id), $second));
            } catch (Throwable $throwable) {
                $secondWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        try {
            $accept->execute($referral, $first);
            $firstTookIt = true;
        } catch (Throwable $throwable) {
            $firstTookIt = $throwable->getMessage();
        }

        $this->assertTrue($secondWaited, "the second pro walked in between the first one's check and its take");
        $this->assertTrue($firstTookIt, 'the first pro was refused the job they took');
        $this->assertSame($first->id, $referral->refresh()->to_user_id);
        $this->assertSame($first->companies()->firstOrFail()->id, $job->refresh()->company_id);
    }

    /**
     * A job one pro passes on, open to two others.
     *
     * @return array{User, User, Appointment, JobReferral}
     */
    private function aReferralOpenToTwo(): array
    {
        $from = $this->pro('Dana');
        $first = $this->pro('Luis');
        $second = $this->pro('Ana');
        $customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Test', 'email' => uniqid('maria').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $job = Appointment::create([
            'company_id' => $from->companies()->firstOrFail()->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate repair',
        ]);
        $referral = JobReferral::create([
            'appointment_id' => $job->id, 'from_user_id' => $from->id,
            'status' => JobReferral::STATUS_OPEN, 'expires_at' => now()->addDay(),
        ]);

        return [$first, $second, $job, $referral];
    }

    private function pro(string $name): User
    {
        $pro = User::create([
            'first_name' => $name, 'last_name' => 'Test', 'email' => uniqid(strtolower($name)).'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        Company::create(['owner_id' => $pro->id, 'name' => "{$name} Fence", 'is_active' => true]);

        return $pro;
    }
}
