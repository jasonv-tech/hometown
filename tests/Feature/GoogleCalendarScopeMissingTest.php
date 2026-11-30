<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\GoogleCalendarToken;
use App\Models\User;
use App\Services\GoogleCalendarService;
use Google\Client as GoogleClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use ReflectionProperty;
use Tests\TestCase;

/**
 * A Google sign-in leaves a token without the calendar scope. Every read of it answered 403 and logged an
 * error, about 66 a day per user; now the first 403 turns the connection off and nothing asks again.
 */
final class GoogleCalendarScopeMissingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_without_the_calendar_scope_is_turned_off_once(): void
    {
        $user = User::factory()->create();
        $token = GoogleCalendarToken::query()->create([
            'user_id' => $user->id, 'access_token' => 'ya29.test', 'refresh_token' => '1//test', 'calendar_id' => 'primary',
            'token_expires_at' => now()->addHour(), 'is_active' => true, 'connected_via_login' => true,
        ]);
        $body = (string) json_encode(['error' => ['code' => 403, 'message' => 'Request had insufficient authentication scopes.',
            'errors' => [['message' => 'Insufficient Permission', 'domain' => 'global', 'reason' => 'insufficientPermissions']], 'status' => 'PERMISSION_DENIED']]);
        // The client renews the access token first, as it does in production, then reads the calendar.
        $renewed = (string) json_encode(['access_token' => 'ya29.renewed', 'expires_in' => 3600, 'token_type' => 'Bearer']);
        $mock = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], $renewed), new Response(403, ['Content-Type' => 'application/json'], $body)]);

        config(['services.google.client_id' => 'client.apps.googleusercontent.com', 'services.google.client_secret' => 'secret']);
        $service = new GoogleCalendarService;
        $client = new ReflectionProperty(GoogleCalendarService::class, 'client')->getValue($service);
        $this->assertInstanceOf(GoogleClient::class, $client);
        $client->setHttpClient(new Client(['handler' => HandlerStack::create($mock)]));
        $log = Log::spy();

        $this->assertCount(0, $service->getEvents($user, Date::now(), Date::now()->addWeek()));
        $this->assertFalse($token->refresh()->is_active);
        $log->shouldNotHaveReceived('error');

        // Turned off, it is not asked again: the mock has no second answer and would throw.
        $this->assertCount(0, $service->getEvents($user->refresh(), Date::now(), Date::now()->addWeek()));
    }
}
