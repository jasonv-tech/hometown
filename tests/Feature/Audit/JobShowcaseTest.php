<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\JobPhoto;
use App\Models\User;
use App\Services\App\JobShowcase;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Finished work a contractor chose to show: final price, before and after photos, and the state the work took place in. More in docs/internal/audit/JobShowcaseTest.md.
 */
final class JobShowcaseTest extends TestCase
{
    use RefreshDatabase;

    private JobShowcase $showcase;

    private User $contractor;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Publishing copies the image bytes to a public-only path, so these
        // fixtures have to be real files rather than rows pointing at nothing.
        Storage::fake('public');
        $this->showcase = resolve(JobShowcase::class);
        $this->contractor = User::factory()->create(['is_contractor' => true]);
    }

    // What may be shown

    public function test_a_finished_job_with_both_ends_photographed_can_be_shown(): void
    {
        $this->assertNull($this->showcase->blockedBecause($this->readyJob()));
    }

    public static function notReady(): Iterator
    {
        yield 'still in progress' => [['status' => 'in_progress'], 'Finish the job first.'];
        yield 'never priced' => [
            ['labor_total' => null, 'materials_total' => null, 'price_min' => null, 'price_max' => null],
            'Add what you charged for it.',
        ];
        yield 'no address' => [['address' => null], 'Add the address so we can show which state it was in.'];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('notReady')]
    public function test_it_says_what_is_missing(array $overrides, string $expected): void
    {
        $job = $this->job($overrides);
        $this->photo($job, 'before');
        $this->photo($job, 'after');

        $this->assertSame($expected, $this->showcase->blockedBecause($job->refresh()));
    }

    public function test_one_end_of_the_job_is_not_a_before_and_after(): void
    {
        $job = $this->job();
        $this->photo($job, 'after');

        $this->assertSame('Add a before photo.', $this->showcase->blockedBecause($job->refresh()));
    }

    /** Reference shots, the app's default kind. */
    public function test_unlabelled_photos_do_not_count(): void
    {
        $job = $this->job();
        $this->photo($job, 'reference');
        $this->photo($job, 'reference');

        $this->assertSame('Add a before photo.', $this->showcase->blockedBecause($job->refresh()));
    }

    // The price

    public function test_the_price_shown_is_what_was_billed_not_what_was_guessed(): void
    {
        $job = $this->job(['price_min' => 400, 'price_max' => 800]);

        $this->assertEqualsWithDelta(2600.0, $this->showcase->finalPrice($job), PHP_FLOAT_EPSILON, 'labor plus materials, not the estimate it started from');
    }

    public function test_with_no_totals_it_falls_back_to_the_estimate(): void
    {
        $job = $this->job([
            'labor_total' => null, 'materials_total' => null,
            'price_min' => 1000, 'price_max' => 1600,
        ]);

        $this->assertEqualsWithDelta(1600.0, $this->showcase->finalPrice($job), PHP_FLOAT_EPSILON);
    }

    // The state, and only the state

    public static function addresses(): Iterator
    {
        yield 'street, city, state zip' => ['3942 Promenade Pkwy, Diberville, MS 39564, USA', 'MS'];
        yield 'no country' => ['1470 Pass Rd, Biloxi, MS 39531', 'MS'];
        yield 'state last, no zip' => ['815 Beachview Dr, Ocean Springs, MS', 'MS'];
        yield 'lowercase' => ['18 sauvolle ct, ocean springs, ms 39564', 'MS'];
        yield 'a different state' => ['500 Congress Ave, Austin, TX 78701', 'TX'];
        yield 'zip plus four' => ['1 Main St, Dallas, TX 75201-1234', 'TX'];
    }

    #[DataProvider('addresses')]
    public function test_it_reads_the_state_out_of_an_address(string $address, string $expected): void
    {
        $this->assertSame($expected, $this->showcase->state($this->job(['address' => $address])));
    }

    public static function notAStateCode(): Iterator
    {
        yield 'a business name' => ['MS Office Park, 4 Elm, Springfield'];
        yield 'nothing usable' => ['Around the back'];
        yield 'empty' => [''];
    }

    #[DataProvider('notAStateCode')]
    public function test_it_refuses_to_guess(string $address): void
    {
        $this->assertNull(
            $this->showcase->state($this->job(['address' => $address])),
            'a wrong state is worse than no state: it misprices the job for whoever reads it',
        );
    }

    // Publishing is a snapshot

    public function test_publishing_freezes_the_price_and_the_state(): void
    {
        $job = $this->showcase->publish($this->readyJob());

        $this->assertSame('MS', $job->showcase_state);
        $this->assertEqualsWithDelta(2600.0, (float) $job->showcase_price, 0.001);
        $this->assertNotNull($job->showcased_at);
    }

    public function test_editing_the_job_later_does_not_rewrite_what_was_shown(): void
    {
        $job = $this->showcase->publish($this->readyJob());

        $job->update(['labor_total' => 99, 'materials_total' => 0]);

        $this->assertEqualsWithDelta(
            2600.0,
            (float) $job->refresh()->showcase_price,
            0.001,
            'a stranger was shown a number; changing the job must not change it under them',
        );
    }

    public function test_withdrawing_takes_it_all_back_down(): void
    {
        $job = $this->showcase->withdraw($this->showcase->publish($this->readyJob()));

        $this->assertNull($job->showcased_at);
        $this->assertNull($job->showcase_state);
        $this->assertNull($job->showcase_price);
    }

    // What a stranger is allowed to see

    public function test_the_public_payload_carries_the_work_and_nothing_of_the_customer(): void
    {
        $job = $this->showcase->publish($this->readyJob());
        $payload = $this->showcase->publicPayload($job->refresh()->load('photos'));

        $this->assertSame('100 ft cedar privacy fence', data_get($payload, 'service'));
        $this->assertEqualsWithDelta(2600.0, data_get($payload, 'price'), PHP_FLOAT_EPSILON);
        $this->assertSame('MS', data_get($payload, 'state'));
        $this->assertCount(1, $this->arr(data_get($payload, 'before')));
        $this->assertCount(1, $this->arr(data_get($payload, 'after')));

        $flat = json_encode($payload);
        foreach (['Promenade', '39564', $job->client_id, 'address', 'user_id'] as $mustNotLeak) {
            $this->assertStringNotContainsString(
                (string) $mustNotLeak,
                (string) $flat,
                "the public payload leaked {$mustNotLeak}",
            );
        }
    }

    public function test_before_and_after_stay_on_their_own_sides(): void
    {
        $job = $this->job();
        $before = $this->photo($job, 'before');
        $after = $this->photo($job, 'after');
        $during = $this->photo($job, 'during');

        // Published first, because the wall serves a public copy that only exists once a contractor has said yes, and
        // the during shot must not get one at all.
        $this->showcase->publish($job->refresh()->load('photos'));

        $payload = $this->showcase->publicPayload($job->refresh()->load('photos'));

        $this->assertCount(1, $this->arr(data_get($payload, 'before')));
        $this->assertCount(1, $this->arr(data_get($payload, 'after')));
        $this->assertStringContainsString(($before->refresh()->showcase_path ?? ''), Typed::string(data_get(data_get($payload, 'before'), '0.url')));
        $this->assertStringContainsString(($after->refresh()->showcase_path ?? ''), Typed::string(data_get(data_get($payload, 'after'), '0.url')));
        $this->assertNull(
            $during->refresh()->showcase_path,
            'a mid-job photo was copied somewhere the public can read it',
        );
    }

    /**
     * Addresses whose first two letters that spell a state are not the state. A wrong state is worse than none: it
     * misprices the job for exactly the person the feature exists to inform.
     */
    public static function misreadAddresses(): Iterator
    {
        yield 'a street name that reads as a state' => ['1200 Getty Center Dr, Los Angeles, CA 90049', 'CA'];
        yield 'the word "in" inside a suite line' => ['Suite 300 in 10000 Memorial Dr, Houston, TX 77024', 'TX'];
        yield '"La" as part of a street' => ['La Jolla Village Dr, San Diego, CA 92101', 'CA'];
        yield '"De" as part of a street' => ['De Gaulle Ave, New Orleans, LA 70112', 'LA'];
        yield 'two addresses in one line' => [
            'Materials at 100 Depot St, Mobile, AL 36602; work at 20 Oak St, Gulfport, MS 39507',
            'MS',
        ];
    }

    #[DataProvider('misreadAddresses')]
    public function test_the_state_is_read_from_the_end_not_the_first_match(
        string $address,
        string $expected,
    ): void {
        $this->assertSame($expected, $this->showcase->state($this->job(['address' => $address])));
    }

    /**
     * A contractor types the state as often as they abbreviate it, and the job
     * parser copies whatever the customer wrote. Refusing those told them to
     * "add the address" about an address already on the screen.
     */
    public static function spelledOut(): Iterator
    {
        yield 'name and zip' => ['123 Main St, Biloxi, Mississippi 39531', 'MS'];
        yield 'name alone' => ['123 Main St, Biloxi, Mississippi', 'MS'];
        yield 'two words' => ['1 Elm St, Raleigh, North Carolina 27601', 'NC'];
        yield 'code then country' => ['123 Main St, Biloxi, MS, US', 'MS'];
    }

    #[DataProvider('spelledOut')]
    public function test_a_state_written_out_is_still_a_state(string $address, string $expected): void
    {
        $this->assertSame($expected, $this->showcase->state($this->job(['address' => $address])));
    }

    /** Not everywhere is in the United States. */
    public function test_a_foreign_address_is_not_forced_into_a_state(): void
    {
        $this->assertNull(
            $this->showcase->state($this->job(['address' => '1234 Queen St W, Toronto, Ontario, CA'])),
            'CA at the end of a Canadian address is a country, not California',
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function job(array $overrides = []): AppJob
    {
        return AppJob::create(array_merge([
            'user_id' => $this->contractor->id,
            'client_id' => (string) Str::uuid(),
            'status' => 'completed',
            'service_title' => '100 ft cedar privacy fence',
            'service_description' => 'Six foot, flat yard, no gate.',
            'address' => '3942 Promenade Pkwy, Diberville, MS 39564, USA',
            'labor_total' => 1650,
            'materials_total' => 950,
            'completed_at' => now()->subDay(),
            'updated_at_ms' => 1_700_000_000_000,
        ], $overrides));
    }

    private function photo(AppJob $job, string $kind): JobPhoto
    {
        $path = "job-photos/2026/08/{$kind}-{$job->id}.jpg";
        Storage::disk('public')->put($path, "pixels: {$kind}");

        return JobPhoto::create([
            'subject_type' => AppJob::class,
            'subject_id' => $job->id,
            'kind' => $kind,
            'path' => $path,
            'disk' => 'public',
            'mime' => 'image/jpeg',
            'bytes' => 2048,
            'uploaded_by_user_id' => $this->contractor->id,
        ]);
    }

    private function readyJob(): AppJob
    {
        $job = $this->job();
        $this->photo($job, 'before');
        $this->photo($job, 'after');

        return $job->refresh();
    }
}
