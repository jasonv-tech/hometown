<?php

declare(strict_types=1);

namespace Tests\Concurrency;

use App\Actions\Crm\ApproveQuoteAction;
use App\Actions\Crm\DeclineQuoteAction;
use App\Enums\QuoteStatus;
use App\Models\ActivityEntry;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\QuoteSignature;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Override;
use Throwable;

/**
 * A customer answering a quote from /q/{token}, on the engine production runs. ApproveQuoteAction reads the quote with
 * lockForUpdate(). More in docs/internal/audit/QuoteAnswerLockTest.md.
 */
final class QuoteAnswerLockTest extends ConcurrencyTestCase
{
    private const string SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * Without the lock the second tab read "sent" too, approved, and the first
     * one then hit the unique signature and answered 500. With it, the second
     * tab waits for the first; in a browser it would then read "approved".
     */
    public function test_a_second_tab_waits_instead_of_signing_over_the_first(): void
    {
        $quote = $this->sentQuote();
        $default = DB::getDefaultConnection();
        $secondTabWaited = null;

        Event::listen(QueryExecuted::class, function (QueryExecuted $query) use ($quote, $default, &$secondTabWaited): void {
            if ($secondTabWaited !== null || $query->connectionName !== $default || ! str_contains($query->sql, 'from `quotes`')) {
                return;
            }

            $secondTabWaited = false;

            DB::setDefaultConnection(self::OTHER);
            try {
                DB::connection(self::OTHER)->transaction(fn (): Quote => resolve(ApproveQuoteAction::class)->execute($quote, $this->signature(), '203.0.113.9', 'second tab'));
            } catch (Throwable $throwable) {
                $secondTabWaited = $this->causedByConcurrencyError($throwable) ? true : throw $throwable;
            } finally {
                DB::setDefaultConnection($default);
            }
        });

        resolve(ApproveQuoteAction::class)->execute($quote, $this->signature(), '203.0.113.8', 'first tab');

        $this->assertTrue($secondTabWaited, 'the second tab walked through while the first one was approving');
        $this->assertSame(QuoteStatus::Approved, $quote->refresh()->status);
        $this->assertSame(1, QuoteSignature::where('quote_id', $quote->id)->count());
    }

    /**
     * activity_entries.summary and the user agent columns hold 255 characters,
     * and MariaDB in strict mode refuses anything longer, which rolled the
     * whole answer back with a 500. The page lets a customer write 1,000.
     */
    public function test_a_long_reason_or_user_agent_still_saves(): void
    {
        $reason = str_repeat('We found someone closer to us. ', 32);

        $declined = resolve(DeclineQuoteAction::class)->execute($this->sentQuote(), $reason);

        $this->assertSame(QuoteStatus::Declined, $declined->refresh()->status);
        $entry = ActivityEntry::where('kind', 'quote.declined')->sole();
        $this->assertLessThanOrEqual(255, mb_strlen((string) $entry->summary));
        $this->assertSame($reason, data_get($entry->payload, 'reason'), 'the reason the pro reads was cut');

        $approved = resolve(ApproveQuoteAction::class)->execute($this->sentQuote(), $this->signature(), '203.0.113.8', str_repeat('Mozilla/5.0 (Macintosh) ', 30));

        $this->assertSame(255, mb_strlen((string) $approved->refresh()->approved_user_agent));
        $this->assertSame(255, mb_strlen(Typed::string(QuoteSignature::where('quote_id', $approved->id)->value('signed_user_agent'))));
    }

    private function sentQuote(): Quote
    {
        $owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => uniqid('o').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => uniqid('m').'@example.test']);

        return Quote::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => QuoteStatus::Sent->value,
            'total_cents' => 180000,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function signature(): array
    {
        return ['signed_by_name' => 'Maria Lopez', 'image' => self::SIGNATURE];
    }
}
