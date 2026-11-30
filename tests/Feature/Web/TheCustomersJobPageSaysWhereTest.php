<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use App\Models\UsLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A job booked with only a ZIP showed "Address: 39531", which reads as broken
 * data. The page names the town instead, as an area, and a street stays an address.
 */
final class TheCustomersJobPageSaysWhereTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_job_known_only_by_its_zip_names_the_town(): void
    {
        UsLocation::create(['city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39531', 'latitude' => 30.39, 'longitude' => -88.93]);
        $customer = User::factory()->create();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'service_address' => '39531',
        ]);
        $page = fn () => $this->actingAs($customer)->get("/portal/client/appointments/{$job->id}")->assertOk()->viewData('appointment');

        $shown = $page();
        $this->assertSame('Biloxi, MS 39531', data_get($shown, 'service_area'));
        $shown = $page();
        $this->assertTrue(data_get($shown, 'ask_for_street'));

        // Once the visit is over, or off, there is nowhere to send the street.
        $job->update(['status' => 'completed']);
        $shown = $page();
        $this->assertSame(['Biloxi, MS 39531', false], [data_get($shown, 'service_area'), data_get($shown, 'ask_for_street')]);
        $job->update(['status' => 'scheduled', 'scheduled_at' => now()->subDays(3)]);
        $shown = $page();
        $this->assertFalse(data_get($shown, 'ask_for_street'));

        $job->update(['service_address' => '120 Beach Blvd, Biloxi, MS 39531', 'scheduled_at' => now()->addDays(2)]);
        $shown = $page();
        $this->assertSame([null, false], [data_get($shown, 'service_area'), data_get($shown, 'ask_for_street')]);
    }

    /**
     * Most bookings Homie made with no street kept no address at all, or a town,
     * and the asking only knew a bare ZIP: nobody asked, and saving the street
     * from the page was refused. The area comes from the ZIP the customer typed.
     */
    public function test_a_booking_with_no_address_or_only_a_town_asks_for_the_street_too(): void
    {
        UsLocation::create(['city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39531', 'latitude' => 30.39, 'longitude' => -88.93]);
        $customer = User::factory()->create(['first_name' => 'Jane']);
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'created_by_ai' => true,
        ]);
        $homie = ChatThread::create(['is_ai_chat' => true, 'appointment_id' => $job->id, 'origin_type' => 'web']);
        ChatMessage::create(['thread_id' => $homie->id, 'role' => 'user', 'content' => 'My side gate sticks. 39531']);
        $page = fn () => $this->actingAs($customer)->get("/portal/client/appointments/{$job->id}")->assertOk()->viewData('appointment');

        $shown = $page();
        $this->assertSame(['Biloxi, MS 39531', true], [data_get($shown, 'service_area'), data_get($shown, 'ask_for_street')]);
        $this->assertTrue(data_get($this->actingAs($pro)->get("/portal/contractor/projects/{$job->id}")->viewData('project'), 'needs_street'));
        $this->assertStringContainsString('Add it on your appointment page', new AppointmentNotificationMail('day_before_reminder', $job, $customer)->render());

        // Written as every address is: the state from the ZIP, and the town when it was left out.
        $this->actingAs($customer)->postJson("/portal/client/appointments/{$job->id}/address", ['address' => '12 Pine St, Biloxi'])
            ->assertOk()->assertJsonPath('service_address', '12 Pine St, Biloxi, MS 39531');
        $job->update(['service_address' => null]);
        $this->actingAs($customer)->postJson("/portal/client/appointments/{$job->id}/address", ['address' => '12 Pine St'])
            ->assertOk()->assertJsonPath('service_address', '12 Pine St, Biloxi, MS 39531');

        // A town is not a street; a number after the street name is.
        $job->update(['service_address' => 'Long Beach, MS']);
        $shown = $page();
        $this->assertTrue(data_get($shown, 'ask_for_street'));
        $job->update(['service_address' => 'Oak St. 123, Gulfport, MS 39501, USA']);
        $shown = $page();
        $this->assertSame([null, false], [data_get($shown, 'service_area'), data_get($shown, 'ask_for_street')]);
    }

    /** The pro's email said "Their address and phone are below" over a bare ZIP, and the customer was never asked. */
    public function test_the_pro_and_the_customer_are_told_a_street_is_missing(): void
    {
        $customer = User::factory()->create(['first_name' => 'Jane']);
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'service_address' => '39531',
        ]);

        $toThePro = new AppointmentNotificationMail('new_service_booked', $job, $pro)->render();
        $this->assertStringContainsString('There’s no street address yet: ask them for it.', $toThePro);
        // The area as the panel and the job's page name it, not a bare "39531, no street yet".
        $this->assertStringContainsString(e($job->area()).' · no street yet', $toThePro);
        $this->assertStringNotContainsString('39531, no street yet', $toThePro);
        $this->assertStringNotContainsString('address and phone are below', $toThePro);

        foreach (['new_service', 'accepted', 'day_before_reminder'] as $type) {
            $this->assertStringContainsString('Add it on your appointment page', new AppointmentNotificationMail($type, $job, $customer)->render(), $type);
        }

        $this->assertTrue(data_get($this->actingAs($pro)->get("/portal/contractor/projects/{$job->id}")->assertOk()->viewData('project'), 'needs_street'));
    }

    /**
     * The customer was told to send the street in a message, and the pro to ask
     * for it, but nothing kept it on the job: it stayed "Only a ZIP so far", and
     * the reminders kept asking. Either of them can give it now.
     */
    public function test_the_customer_or_the_pro_gives_the_street_and_the_asking_stops(): void
    {
        $customer = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Doe']);
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'service_address' => '39531',
        ]);

        $first = $job();
        $this->actingAs($customer)->postJson("/portal/client/appointments/{$first->id}/address", ['address' => '39531'])
            ->assertStatus(422)->assertJsonPath('errors.address.0', 'Write the street and number, like 12 Pine St.');
        // A street with no number was saved, "Address saved" was shown, and the page went on asking for it.
        $this->actingAs($customer)->postJson("/portal/client/appointments/{$first->id}/address", ['address' => 'Pine Street 39531'])
            ->assertStatus(422)->assertJsonPath('errors.address.0', 'Write the street and number, like 12 Pine St.');
        $this->assertTrue($first->refresh()->lacksAStreet());
        $this->actingAs(User::factory()->create())->postJson("/portal/client/appointments/{$first->id}/address", ['address' => '12 Pine St, Biloxi'])
            ->assertNotFound();
        $this->actingAs($customer)->postJson("/portal/client/appointments/{$first->id}/address", ['address' => '12 Pine St, Biloxi'])
            ->assertOk()->assertJsonPath('service_address', '12 Pine St, Biloxi, 39531');
        $this->assertFalse($first->refresh()->lacksAStreet());
        $this->assertStringNotContainsString('street address yet', new AppointmentNotificationMail('day_before_reminder', $this->reloaded($first), $customer)->render());
        // The pro hears it where they look first, so nobody calls to ask for it again.
        $this->assertSame(
            ['Jane Doe added the street address for Gate repair: 12 Pine St, Biloxi, 39531.'],
            Notification::where('receiver_id', $pro->id)->pluck('message')->all(),
        );

        $second = $job();
        $this->actingAs($pro)->postJson("/portal/contractor/projects/{$second->id}/address", ['address' => '40 Oak Ave, Biloxi, MS 39531'])
            ->assertOk()->assertJsonPath('appointment.needs_street', false);
        $this->assertSame('40 Oak Ave, Biloxi, MS 39531', $second->refresh()->service_address);

        // A job that is over takes nothing more.
        $third = $job();
        $third->update(['status' => 'completed']);
        $this->actingAs($pro)->postJson("/portal/contractor/projects/{$third->id}/address", ['address' => '40 Oak Ave'])->assertStatus(422);
    }

    /** "12 Pine St, Biloxi, MS" came back as "12 Pine St, Biloxi, MS, MS 39530", the address every page and email shows. */
    public function test_the_street_is_completed_with_only_what_it_leaves_out(): void
    {
        UsLocation::create(['city' => 'Biloxi', 'state_name' => 'Mississippi', 'state_abbr' => 'MS', 'zipcode' => '39530', 'latitude' => 30.40, 'longitude' => -88.89]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $given = function (string $zip, string $street) use ($company): string {
            $job = Appointment::create([
                'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
                'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair', 'service_address' => $zip,
            ]);
            $job->giveStreetAddress($street);

            return (string) $job->refresh()->service_address;
        };

        $this->assertSame('12 Pine St, Biloxi, MS 39530', $given('39530', '12 Pine St'));
        $this->assertSame('12 Pine St, Biloxi, MS 39530', $given('39530', '12 Pine St, Biloxi'));
        $this->assertSame('12 Pine St, Biloxi, MS 39530', $given('39530', '12 Pine St, Biloxi, MS'));
        // A street that brings its own ZIP is kept as the customer wrote it.
        $this->assertSame('12 Pine St, Biloxi, MS 39532', $given('39530', '12 Pine St, Biloxi, MS 39532'));
        // The table has a town's main ZIP only; another ZIP on the coast still gets its state.
        $this->assertSame('7 Oak Ave, Biloxi, MS 39531', $given('39531', '7 Oak Ave, Biloxi'));
    }
}
