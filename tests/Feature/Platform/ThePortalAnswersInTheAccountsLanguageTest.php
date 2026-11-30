<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The developer portal's server speaks the account's language, and only there. */
final class ThePortalAnswersInTheAccountsLanguageTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_a_spanish_account_gets_its_errors_in_spanish(): void
    {
        $owner = User::factory()->create(['language' => 'es-MX']);
        $this->tenant(['owner_user_id' => $owner->id]);

        $this->actingAs($owner)->postJson('/portal/api/developer/legal/accept', ['accept' => false])->assertUnprocessable()
            ->assertJsonPath('errors.accept.0', 'Marca la casilla para aceptar los Términos de la API y el Acuerdo de Tratamiento de Datos.');
        $this->getJson('/portal/api/developer/usage?from=yesterday')->assertUnprocessable()
            ->assertJsonPath('errors.from.0', 'La fecha de inicio debe tener el formato Y-m-d.');
    }

    public function test_an_english_account_reads_english_and_the_rest_of_the_site_keeps_its_language(): void
    {
        $owner = User::factory()->create(['language' => 'en']);
        $this->tenant(['owner_user_id' => $owner->id]);

        $this->actingAs($owner)->postJson('/portal/api/developer/legal/accept', ['accept' => false])->assertUnprocessable()
            ->assertJsonPath('errors.accept.0', 'Tick the box to accept the API Terms and the Data Processing Agreement.');
        $this->actingAs(User::factory()->create(['language' => 'es']))->get('/legal/api-terms')->assertOk();
        $this->assertSame('en', app()->getLocale());
    }
}
