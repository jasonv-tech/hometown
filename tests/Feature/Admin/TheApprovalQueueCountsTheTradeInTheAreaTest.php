<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\ContractorVerificationDocument;
use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use App\Models\User;
use App\Services\TradeCoverage;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The site promises "No more than 2 pros per trade per service area" and nothing counted them: approving a plumber in
 * 39531 looked the same whether none or five already worked there. The queue now says how many verified pros of the
 * trade cover the area.
 */
final class TheApprovalQueueCountsTheTradeInTheAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_queue_says_how_many_verified_pros_of_the_trade_cover_the_area(): void
    {
        $this->pro('Plumbing', ['zipcode' => '39531']);
        $this->pro('Plumbing', ['zipcode' => '39531']);
        // Under review is not verified: it is in the queue, and it does not count.
        $reviewing = $this->pro('Plumbing', ['zipcode' => '39531'], verification: 'under_review');
        $this->pro('Electrical', ['zipcode' => '39531']);
        $elsewhere = $this->pro('Plumbing', ['zipcode' => '39530', 'service_area' => 'Biloxi'], verification: 'unverified', status: 'pending');

        $rows = data_get($this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get('/dashboard/v2/pending-contractors')
            ->viewData('page'), 'props.contractors.data');
        $coverage = array_column(array_map(fn (mixed $row): array => [data_get($row, 'company.id'), data_get($row, 'trade_coverage')], $this->arr($rows)), 1, 0);
        // By key: the rows come newest first, and two made in the same second can come either way.
        $shown = array_intersect_key($coverage, [$reviewing->id => true, $elsewhere->id => true]);
        ksort($shown);

        $this->assertSame([$reviewing->id => 2, $elsewhere->id => 0], $shown);
    }

    /** Each row looked up every verified pro of its trade on its own: 25 rows, 25 lookups. */
    public function test_the_page_looks_up_the_trades_once(): void
    {
        $this->pro('Plumbing', ['zipcode' => '39531']);
        foreach (range(1, 4) as $i) {
            $this->pro(($i % 2) !== 0 ? 'Plumbing' : 'Electrical', ['zipcode' => '39531'], verification: 'unverified', status: 'pending');
        }

        $lookups = 0;
        DB::listen(function (QueryExecuted $query) use (&$lookups): void {
            $lookups += (int) (str_contains($query->sql, '"primary_specialty" in') || str_contains($query->sql, '"primary_specialty" = '));
        });

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2/pending-contractors')->assertOk();

        $this->assertSame(1, $lookups);
    }

    public function test_on_the_map_a_pro_covers_what_their_radius_reaches(): void
    {
        // Biloxi, and pros 20 km and 50 km away, each working 30 km out.
        $this->pro('Plumbing', ['latitude' => 30.5760, 'longitude' => -88.8760, 'service_radius_km' => 30]);
        $this->pro('Plumbing', ['latitude' => 30.8560, 'longitude' => -88.8860, 'service_radius_km' => 30]);
        $newcomer = $this->pro('Plumbing', ['latitude' => 30.3960, 'longitude' => -88.8853], verification: 'unverified', status: 'pending');

        $this->assertSame(1, resolve(TradeCoverage::class)->coveringCount($newcomer));
    }

    /** The queue mixed pros ready to approve with sign-ups Approve would refuse, and said which only on trying. */
    public function test_the_queue_says_who_can_be_approved_now(): void
    {
        $subtype = SpecialtySubtype::create([
            'specialty_id' => Specialty::create(['name' => 'Plumbing', 'slug' => 'plumbing'])->id,
            'name' => 'Leak repair', 'tags' => ['leak'],
        ]);
        $ready = $this->pro('Plumbing', ['service_area' => 'Biloxi', 'latitude' => 30.39, 'longitude' => -88.88], verification: 'under_review', status: 'pending');
        $ready->specialtySubtypes()->attach($subtype->id);
        $ready->owner?->forceFill(['email_verified_at' => now()])->save();
        // Ready means their ID is in too, waiting to be checked.
        ContractorVerificationDocument::create(['user_id' => $ready->owner_id, 'type' => 'id_front', 'file_path' => 'verification/id.jpg', 'status' => 'pending', 'uploaded_at' => now()]);
        $settingUp = $this->pro('Plumbing', ['zipcode' => '39530'], verification: 'unverified', status: 'pending');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $props = data_get($this->actingAs($admin)->get('/dashboard/v2/pending-contractors')->viewData('page'), 'props');

        $this->assertSame(['ready' => 1, 'missing' => 1], data_get($props, 'counts'));
        $readyOnly = data_get($this->actingAs($admin)->get('/dashboard/v2/pending-contractors?show=ready')->viewData('page'), 'props.contractors.data');
        $this->assertSame([$ready->id], array_column($this->arr(array_column($this->arr($readyOnly), 'company')), 'id'));
        $this->assertSame([[], 'to_review'], [data_get($readyOnly, '0.missing'), data_get($readyOnly, '0.id_status')]);
        $settingUpRow = collect($this->arr(data_get($props, 'contractors.data')))->firstWhere('company.id', $settingUp->id);
        // The team's words, not the ones written to the pro.
        $this->assertContains('Service area', $this->arr(data_get($settingUpRow, 'missing')));
        $this->assertSame('none', data_get($settingUpRow, 'id_status'));
    }

    /**
     * @param  array<string, string>|array<string, float>|array<string, int>  $company
     */
    private function pro(string $trade, array $company, string $verification = 'verified', string $status = 'approved'): Company
    {
        $owner = User::factory()->create([
            'is_contractor' => true, 'contractor_status' => $status,
            'contractor_verification_status' => $verification, 'contractor_account_status' => 'active',
        ]);
        $pro = Company::create(['owner_id' => $owner->id, 'name' => "{$trade} pro {$owner->id}", 'is_active' => true]);
        $pro->forceFill(['primary_specialty' => $trade, ...$company])->save();

        return $pro;
    }
}
