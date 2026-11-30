<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Enums\Developers\DeveloperStatus;
use App\Models\Developers\DeveloperAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** Invites a developer by email, or waives Hometown's share of a developer's sales until a date. */
final class PlatformDeveloper extends Command
{
    protected $signature = 'platform:developer {action : invite or waive} {target : an email to invite, or a developer id (dev_…)} {--name= : The developer\'s name, when inviting} {--until= : Last day of the waiver}';

    protected $description = 'Invite a developer or waive their revenue share';

    public function handle(): int
    {
        $target = (string) $this->argument('target');

        return match ((string) $this->argument('action')) {
            'invite' => $this->invite($target),
            'waive' => $this->waive($target),
            default => $this->refuse('The action is invite or waive.'),
        };
    }

    private function invite(string $email): int
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->refuse("{$email} is not an email address.");
        }

        $name = (string) ($this->option('name') ?? Str::before($email, '@'));
        DeveloperAccount::query()->firstOrCreate(['contact_email' => $email], ['name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)), 'status' => DeveloperStatus::Pending]);
        $this->info("{$email} is invited. They open the account at /portal/developer/signup?account_type=developer with that email.");

        return self::SUCCESS;
    }

    private function waive(string $publicId): int
    {
        $developer = DeveloperAccount::query()->where('public_id', $publicId)->first();
        $until = $this->option('until');
        if (! $developer instanceof DeveloperAccount || ! is_string($until)) {
            return $this->refuse('Name a developer (dev_…) and --until=YYYY-MM-DD.');
        }

        $developer->forceFill(['share_waived_until' => Date::parse($until)->toDateString()])->save();
        $this->info("{$developer->name} keeps every sale until {$until}.");

        return self::SUCCESS;
    }

    private function refuse(string $why): int
    {
        $this->error($why);

        return self::FAILURE;
    }
}
