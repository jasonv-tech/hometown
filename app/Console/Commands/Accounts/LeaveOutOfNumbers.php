<?php

declare(strict_types=1);

namespace App\Console\Commands\Accounts;

use App\Models\User;
use App\Support\PlayTestRobot;
use App\Support\Typed;
use Illuminate\Console\Command;

/**
 * Leaves accounts out of the numbers and the pros' emails: Google's pre-launch robots (found by their address), or the
 * accounts given by id as test accounts, the team's own, or a person's second account. "--back" counts them again.
 * Nothing else about the account changes.
 */
final class LeaveOutOfNumbers extends Command
{
    protected $signature = 'accounts:leave-out
        {reason : robot, test, team or duplicate}
        {ids?* : The accounts, by id; with "robot" and no ids, every robot address}
        {--back : Count these accounts again}
        {--dry : Say who and change nothing}';

    protected $description = 'Leave robots, test accounts and the team out of the numbers';

    public function handle(): int
    {
        $reason = Typed::string($this->argument('reason'));
        if (! in_array($reason, User::LEFT_OUT_REASONS, true)) {
            $this->error('The reason is robot, test, team or duplicate.');

            return self::INVALID;
        }

        /** @var list<string> $given */
        $given = (array) $this->argument('ids');
        $ids = array_values(array_filter(array_map(intval(...), $given), static fn (int $id): bool => $id > 0));
        if ($ids === [] && $reason !== 'robot') {
            $this->error('Give the accounts by id.');

            return self::INVALID;
        }

        $accounts = User::withTrashed()
            ->when($ids !== [], static fn ($q) => $q->whereIn('id', $ids))
            ->get(['id', 'email', 'left_out_of_numbers'])
            ->filter(static fn (User $u): bool => $ids !== [] || PlayTestRobot::is($u->email));

        $back = Typed::given($this->option('back'));
        $changed = 0;
        foreach ($accounts as $account) {
            $want = $back ? null : $reason;
            if ($account->left_out_of_numbers === $want) {
                continue;
            }

            $this->line("{$account->id} {$account->email}");
            if (! Typed::given($this->option('dry'))) {
                $account->forceFill(['left_out_of_numbers' => $want])->saveQuietly();
            }

            $changed++;
        }

        $verb = Typed::given($this->option('dry')) ? 'Would change' : 'Changed';
        $this->info("{$verb} {$changed} accounts.");

        return self::SUCCESS;
    }
}
