<?php

declare(strict_types=1);

namespace App\Console\Commands\Accounts;

use App\Actions\Auth\StartAccountAction;
use App\Models\User;
use App\Support\Phone;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * The old site's signups (April 2021 to April 2025) as accounts here, each on the day they signed up there. Nothing is
 * sent to anyone: they come in by signing in with their email, a code or a password reset. A pro's business starts
 * inactive, so no customer is matched with it, and they join the approval queue once they come back. An address that
 * already has an account is left as it is, so running it twice adds nobody twice.
 *
 * The file is the cleaned list (scratchpad olddb/import-old-only.csv, 25 Nov 2026): Type, First name, Last name,
 * Business, Email, Phone, ZIP, Signed up, Other emails.
 */
final class ImportOldSiteSignups extends Command
{
    protected $signature = 'accounts:import-old-site {file : The cleaned CSV} {--dry : Say what would be added and add nothing}';

    protected $description = "Bring the old site's signups over as accounts, without sending them anything";

    public function handle(StartAccountAction $start): int
    {
        $rows = $this->rows(Typed::string($this->argument('file')));
        if ($rows === null) {
            return self::FAILURE;
        }

        $dry = Typed::given($this->option('dry'));
        $added = ['Contractor' => 0, 'Customer' => 0];
        $there = 0;
        foreach ($rows as $row) {
            $email = strtolower(trim($row['Email']));
            if (User::withTrashed()->whereRaw('lower(email) = ?', [$email])->exists()) {
                $there++;

                continue;
            }

            $added[$row['Type']]++;
            if ($dry) {
                continue;
            }

            try {
                DB::transaction(fn () => $this->add($row, $email, $start));
            } catch (Throwable $throwable) {
                $added[$row['Type']]--;
                $this->warn("Not added: {$email}: {$throwable->getMessage()}");
            }
        }

        $verb = $dry ? 'Would add' : 'Added';
        $this->info("{$verb} {$added['Contractor']} pros and {$added['Customer']} customers; {$there} already had an account.");

        return self::SUCCESS;
    }

    /** @param array<string, string> $row */
    private function add(array $row, string $email, StartAccountAction $start): void
    {
        $pro = $row['Type'] === 'Contractor';
        // Noon on the day they signed up, so the date reads the same in every US time zone.
        $joined = CarbonImmutable::parse($row['Signed up'], Timezone::BUSINESS)->setTime(12, 0)->utc();
        $first = trim($row['First name']);
        $last = trim($row['Last name']);

        $user = new User;
        $user->forceFill([
            'first_name' => $first !== '' ? $first : null,
            'last_name' => $last !== '' ? $last : null,
            'email' => $email,
            'phone' => Phone::stored(Typed::filled($row['Phone'])),
            'password' => Hash::make(Str::random(40)),
            'country' => 'US',
            'language' => 'en',
            'timezone' => Timezone::DEFAULT,
            'is_contractor' => $pro,
            'is_dual_profile' => $pro,
            'active_profile' => $pro ? 'contractor' : 'client',
            'is_active' => true,
            'joined_at' => $joined,
            'created_at' => $joined,
            'imported_from' => User::IMPORTED_FROM_OLD_SITE,
        ])->save();

        $business = trim($row['Business']);
        $start->execute($user, $business !== '' ? $business : trim("{$first} {$last}"));

        $zip = Typed::filled(trim($row['ZIP']));
        if ($pro) {
            $company = $user->companies()->first();
            if ($company !== null) {
                $company->forceFill(['zipcode' => $zip, 'created_at' => $joined])->save();
            }
        }

        // What the old site knew that has no column here: the ZIP a customer gave, and the pro's other addresses.
        $metas = array_filter([
            'old_site_zip' => $zip,
            'old_site_other_emails' => Typed::filled(trim($row['Other emails'])),
        ], static fn (?string $value): bool => $value !== null);
        foreach ($metas as $key => $value) {
            $user->metas()->create(['key' => $key, 'value' => $value]);
        }
    }

    /** @return list<array<string, string>>|null */
    private function rows(string $file): ?array
    {
        $handle = is_readable($file) ? fopen($file, 'r') : false;
        if ($handle === false) {
            $this->error("Cannot read {$file}.");

            return null;
        }

        $header = fgetcsv($handle, escape: '\\');
        $need = ['Type', 'First name', 'Last name', 'Business', 'Email', 'Phone', 'ZIP', 'Signed up', 'Other emails'];
        if (! is_array($header) || array_diff($need, $header) !== []) {
            $this->error('The file needs the columns: '.implode(', ', $need).'.');

            return null;
        }

        $rows = [];
        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if ($line === [null]) {
                continue;
            }

            /** @var array<string, string> $row */
            $row = array_combine($header, array_map(static fn (?string $v): string => (string) $v, $line));
            if (! in_array($row['Type'], ['Contractor', 'Customer'], true) || filter_var(trim($row['Email']), FILTER_VALIDATE_EMAIL) === false) {
                $this->warn('Skipped a line that is not a pro or a customer with an email: '.implode(',', $line));

                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }
}
