<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Pricing\Quote;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\PendingCommand;
use Illuminate\Testing\TestResponse;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/** Values a test reads from JSON or the container, asserted to be what it expects before it uses them. */
trait TypedValues
{
    protected function str(mixed $value): string
    {
        $this->assertIsString($value);

        return $value;
    }

    /** @return array<array-key, mixed> */
    protected function arr(mixed $value): array
    {
        $this->assertIsArray($value);

        return $value;
    }

    /** @param array<string, mixed> $parameters */
    protected function command(string $command, array $parameters = []): PendingCommand
    {
        $pending = $this->artisan($command, $parameters);
        $this->assertInstanceOf(PendingCommand::class, $pending);

        return $pending;
    }

    protected function ownerOf(ApiTenant $tenant): User
    {
        $owner = $tenant->owner;
        $this->assertInstanceOf(User::class, $owner);

        return $owner;
    }

    /**
     * The model as the database has it now; a test that reloads a row it deleted fails here, by name.
     *
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @param  array<int, string>|string  $with
     * @return TModel
     */
    protected function reloaded(Model $model, array|string $with = []): Model
    {
        return $model->fresh($with) ?? throw new LogicException('The '.$model::class.' is no longer in the database.');
    }

    /** Runs one migration file in the direction asked, as the deploy would. */
    protected function migrate(string $file, string $direction = 'up'): void
    {
        $migration = require database_path('migrations/'.$file);
        $run = [$migration, $direction];
        $this->assertIsCallable($run);
        $run();
    }

    protected function bool(mixed $value): bool
    {
        $this->assertIsBool($value);

        return $value;
    }

    /** The quote a price reading carries at that path, asserted to be there. */
    protected function quoteOf(mixed $reading, string $path = 'quote'): Quote
    {
        $quote = data_get($reading, $path);
        $this->assertInstanceOf(Quote::class, $quote);

        return $quote;
    }

    /**
     * The mail of one class the fake queued, typed as that class.
     *
     * @template TMail of Mailable
     *
     * @param  class-string<TMail>  $class
     * @return Collection<int, TMail>
     */
    protected function queuedMail(string $class): Collection
    {
        return Mail::queued($class)->filter(static fn (mixed $mail): bool => $mail instanceof $class)->values();
    }

    /**
     * A value the test needs to be there, asserted before it is used.
     *
     * @template TValue
     *
     * @param  TValue|null  $value
     * @return TValue
     */
    protected function present(mixed $value): mixed
    {
        $this->assertNotNull($value);

        return $value;
    }

    /**
     * A list the view was given (a collection, a page of results or an array) as a collection.
     *
     * @param  TestResponse<Response>  $response
     * @return Collection<array-key, mixed>
     */
    protected function viewed(TestResponse $response, string $key): Collection
    {
        $value = $response->viewData($key);

        return match (true) {
            $value instanceof Collection => $value,
            $value instanceof Paginator => collect($value->items()),
            default => collect($this->arr($value)),
        };
    }

    /**
     * What a redirect flashed to the session under that key.
     *
     * @param  TestResponse<Response>  $response
     */
    protected function flashed(TestResponse $response, string $key): mixed
    {
        $base = $response->baseResponse;
        $this->assertInstanceOf(RedirectResponse::class, $base);

        return $base->getSession()?->get($key);
    }
}
