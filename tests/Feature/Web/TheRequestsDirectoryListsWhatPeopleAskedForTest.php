<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Support\RequestedPlugins;
use App\Http\Support\StoreShowcase;
use Database\Seeders\PluginSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/**
 * Jason, 10-nov: the apps and plugins his meetings curated are the directory developers pick from, on the site and
 * not on a separate one. What exists already says so and leads to the store; nothing is shown as on sale.
 */
final class TheRequestsDirectoryListsWhatPeopleAskedForTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_page_opens_for_anyone_and_says_how_many(): void
    {
        $this->get('/requests')
            ->assertOk()
            ->assertSee('data-page="requests"', false)
            ->assertSee('<title>Requested apps and plugins · Hometown Workforce</title>', false)
            ->assertSee(RequestedPlugins::count().' apps and plugins that pros, homeowners and property managers asked for', false);
    }

    public function test_every_request_reads_whole(): void
    {
        $rows = RequestedPlugins::all();

        $this->assertCount(301, $rows);
        $this->assertSame(count($rows), count(array_unique(array_column($rows, 'slug'))));
        foreach ($rows as $row) {
            $this->assertNotSame('', $row['name'].$row['text'], (string) $row['slug']);
            $this->assertContains($row['side'], ['pros', 'web']);
            $this->assertContains($row['kind'], ['app', 'plugin']);
            $this->assertContains($row['state'], ['open', 'store', 'app', 'coming']);
            $this->assertNotSame([], $row['cats'], (string) $row['slug']);
            // A request has no installs, ratings or buy button to show: only the price the people who asked had in mind.
            $this->assertSame([], array_diff(array_keys($row), ['slug', 'name', 'text', 'kind', 'type', 'side', 'cats', 'state', 'store', 'price']));
            $this->assertSame($row['state'] === 'store', isset($row['store']), (string) $row['slug']);
            $this->assertFalse($row['state'] !== 'open' && isset($row['price']), (string) $row['slug']);
        }
    }

    public function test_what_is_marked_as_in_the_store_is_in_the_store(): void
    {
        $this->seed(PluginSeeder::class);
        $inStore = array_values(array_unique(array_column(array_filter(RequestedPlugins::all(), static fn (array $row): bool => $row['state'] === 'store'), 'store')));

        foreach ($inStore as $slug) {
            $this->assertDatabaseHas('plugins', ['slug' => $slug, 'status' => 'published']);
        }
    }

    public function test_the_store_shows_the_first_open_ones_and_the_way_to_all(): void
    {
        $teaser = StoreShowcase::opportunities();

        $this->assertCount(9, $teaser);
        $open = array_column(array_filter(RequestedPlugins::all(), static fn (array $row): bool => $row['state'] === 'open'), 'name');
        foreach ($teaser as $idea) {
            $this->assertContains($idea['name'], $open);
        }
        $this->get('/developers')->assertOk()->assertSee('requests_total&quot;:301', false);
    }
}
