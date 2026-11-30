<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Store\ActivatePluginAction;
use App\Actions\Store\DeactivatePluginAction;
use App\Domain\Home\HomeTiles;
use App\Models\Store\Plugin;
use App\Models\HomeLayout;
use App\Models\User;
use App\Services\App\MapsService;
use Database\Seeders\PluginSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Override;
use Tests\TestCase;

/**
 * Jason, 7-nov: "the new plugins will add new buttons on the bottom of the homepage of the app", a pro keeps the ones
 * used most where they want them, and the open source version has none preinstalled. Pros who were here before keep
 * every tool they had.
 */
final class TheHomeShowsWhatEachProAddedTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PluginSeeder::class);
        config(['store.home_basics_since' => '2026-12-01']);
    }

    public function test_a_pro_from_before_keeps_every_tool(): void
    {
        // Prospects needs the maps, which this server has off.
        $this->assertSame(array_values(array_diff(HomeTiles::ALL, app(MapsService::class)->enabled() ? [] : ['prospects'])), $this->tiles($this->pro('2026-11-01')));
    }

    public function test_a_new_pro_starts_with_the_basics(): void
    {
        $this->assertSame(HomeTiles::BASICS, $this->tiles($this->pro('2026-12-02')));
    }

    public function test_the_open_edition_starts_with_nothing_but_the_store(): void
    {
        config(['intelligence.edition' => 'community']);

        $this->assertSame(['new_job', 'add_ons'], $this->tiles($this->pro('2026-12-02')));
    }

    public function test_a_tool_added_goes_before_the_store_and_off_when_removed(): void
    {
        $pro = $this->pro('2026-12-02');
        $customers = Plugin::query()->where('slug', 'customers')->sole();
        app(DeactivatePluginAction::class)->execute($pro, $customers);
        app(ActivatePluginAction::class)->execute($pro, $customers);
        $this->assertSame(HomeTiles::BASICS, $this->tiles($pro), 'already there, nothing moves');

        $this->putJson('/api/app/home-tiles', ['tiles' => ['new_job', 'add_ons']])->assertOk();
        app(ActivatePluginAction::class)->execute($pro->refresh(), $customers);
        $this->assertSame(['new_job', 'customers', 'add_ons'], $this->tiles($pro));

        app(DeactivatePluginAction::class)->execute($pro->refresh(), $customers);
        $this->assertSame(['new_job', 'add_ons'], $this->tiles($pro));
    }

    public function test_the_pro_arranges_it_and_cannot_lose_the_store(): void
    {
        $pro = $this->pro('2026-12-02');

        $this->actingAs($pro)->putJson('/api/app/home-tiles', ['tiles' => ['invoices', 'customers', 'invoices']])
            ->assertOk()->assertJsonPath('tiles', ['new_job', 'invoices', 'customers', 'add_ons']);
        $this->assertSame(['new_job', 'invoices', 'customers', 'add_ons'], $this->tiles($pro->refresh()));

        $this->actingAs($pro)->putJson('/api/app/home-tiles', ['tiles' => ['not_a_tile']])->assertUnprocessable();
    }

    public function test_a_tool_this_server_cannot_open_is_not_shown(): void
    {
        config(['intelligence.estimator' => 'off']);

        $this->assertNotContains('snap', $this->tiles($this->pro('2026-11-01')));
    }

    public function test_saving_keeps_a_tool_this_server_hides(): void
    {
        config(['intelligence.estimator' => 'off']);
        $pro = $this->pro('2026-11-01');

        $this->actingAs($pro)->putJson('/api/app/home-tiles', ['tiles' => ['mileage', 'new_job', 'add_ons']])->assertOk();

        $saved = HomeLayout::query()->whereKey($pro->id)->value('tiles');
        $saved = is_string($saved) ? json_decode($saved, true) : $saved;
        $this->assertSame('mileage', $saved[0], 'the pro\'s order holds');
        $this->assertContains('snap', $saved, 'never on screen, so never taken off');
        $this->assertSame('add_ons', end($saved));
        $this->assertNotContains('snap', $this->tiles($pro->refresh()));
    }

    private function pro(string $joined): User
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $pro->forceFill(['created_at' => Carbon::parse($joined)])->save();
        $this->actingAs($pro);

        return $pro;
    }

    /** @return list<string> */
    private function tiles(User $pro): array
    {
        return (array) $this->actingAs($pro)->getJson('/api/app/capabilities', ['X-App-Version' => '1.7.0'])->assertOk()->json('data.config')['dashboard.tiles'];
    }
}
