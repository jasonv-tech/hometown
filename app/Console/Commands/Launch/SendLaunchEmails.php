<?php

declare(strict_types=1);

namespace App\Console\Commands\Launch;

use App\Mail\Launch\LaunchLetterMail;
use App\Mail\Launch\LaunchMail;
use App\Mail\Launch\LaunchWelcomeMail;
use App\Models\User;
use App\Support\EmailSuppression;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The launch emails to the pros: Jason's letter on launch day to every pro already on Hometown, and the welcome from
 * the day after, to them and then to each pro approved later. Runs daily; each pro gets each one once, a pro who
 * stopped these emails gets none, and nothing goes out until LAUNCH_EMAILS is on and the day has come.
 */
final class SendLaunchEmails extends Command
{
    /** @var array<string, class-string<LaunchMail>> */
    public const array KINDS = ['letter' => LaunchLetterMail::class, 'welcome' => LaunchWelcomeMail::class];

    protected $signature = 'launch:send
        {kind : letter or welcome}
        {--to= : Send one sample to this address now and record nothing}
        {--name=Jason : The first name the sample greets}
        {--dry : List who would get it and send nothing}';

    protected $description = 'Send the December 1 launch letter or the welcome email to the pros';

    public function handle(): int
    {
        $kind = Typed::string($this->argument('kind'));
        $mail = self::KINDS[$kind] ?? null;
        if ($mail === null) {
            $this->error('The kind is letter or welcome.');

            return self::INVALID;
        }

        $to = Typed::filled($this->option('to'));
        if ($to !== null) {
            $sample = new User(['first_name' => Typed::string($this->option('name'))]);
            Mail::to($to)->sendNow(new $mail($sample, sample: true));
            $this->info("Sent a sample of the {$kind} to {$to}.");

            return self::SUCCESS;
        }

        $from = CarbonImmutable::parse(Typed::string(config($kind === 'letter' ? 'launch.date' : 'launch.welcome_from')), Timezone::BUSINESS)->startOfDay();
        if (! Typed::given($this->option('dry'))) {
            if (! (bool) config('launch.emails')) {
                $this->info('Launch emails are off (LAUNCH_EMAILS): nothing sent.');

                return self::SUCCESS;
            }

            if (CarbonImmutable::now(Timezone::BUSINESS)->lt($from)) {
                $this->info("The {$kind} goes out from {$from->toDateString()}: nothing sent.");

                return self::SUCCESS;
            }
        }

        [$sent, $skipped] = $this->sendAll($kind, $mail, $from);
        $verb = Typed::given($this->option('dry')) ? 'Would send' : 'Sent';
        $this->info("{$verb} the {$kind} to {$sent} pros; {$skipped} skipped for bounced addresses.");

        return self::SUCCESS;
    }

    /**
     * Active pros with an address who did not stop these emails and have not had this one, robots and test accounts
     * left out. The letter is for the pros already on Hometown on launch day; the welcome, for every pro.
     *
     * @return Builder<User>
     */
    public static function recipients(string $kind, CarbonImmutable $from): Builder
    {
        return User::query()
            ->where('is_contractor', true)
            ->where('is_active', true)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereNull('news_emails_stopped_at')
            // Google's pre-launch robots, test accounts and the team's own are not pros to write to.
            ->whereNull('left_out_of_numbers')
            ->when($kind === 'letter', static fn (Builder $q): Builder => $q->where('created_at', '<', $from->addDay()))
            ->whereNotExists(static fn (QueryBuilder $q): QueryBuilder => $q->from('launch_emails')
                ->whereColumn('launch_emails.user_id', 'users.id')
                ->where('kind', $kind));
    }

    /**
     * @param  class-string<LaunchMail>  $mail
     * @return array{int, int}
     */
    private function sendAll(string $kind, string $mail, CarbonImmutable $from): array
    {
        $sent = 0;
        $skipped = 0;
        $dry = Typed::given($this->option('dry'));
        self::recipients($kind, $from)->orderBy('id')->chunkById(200, function (Collection $users) use ($kind, $mail, $dry, &$sent, &$skipped): void {
            foreach ($users as $user) {
                if (EmailSuppression::has($user->email)) {
                    $skipped++;

                    continue;
                }

                if ($dry) {
                    $this->line("{$user->id} {$user->email}");
                    $sent++;

                    continue;
                }

                // Recorded first: a second run, or a retry of this one, never sends it twice.
                $made = DB::table('launch_emails')->insertOrIgnore(['user_id' => $user->id, 'kind' => $kind, 'sent_at' => now()]);
                if ($made === 0) {
                    continue;
                }

                try {
                    Mail::to($user->email)->queue(new $mail($user));
                    $sent++;
                } catch (Throwable $throwable) {
                    DB::table('launch_emails')->where('user_id', $user->id)->where('kind', $kind)->delete();
                    $this->warn("Could not queue the {$kind} for {$user->id}: {$throwable->getMessage()}");
                }
            }
        });

        return [$sent, $skipped];
    }
}
