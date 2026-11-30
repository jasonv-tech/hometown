<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Give someone back-office access by email, whether or not they already have an account. More in
 * docs/internal/audit/GrantStaffAccess.md.
 */
class GrantStaffAccess extends Command
{
    protected $signature = 'staff:grant
        {email : Who to grant access to}
        {--role=sales_rep : Back-office role (see User::BACKOFFICE_ROLES)}
        {--name= : First name, used only when creating a new account}
        {--no-email : Skip the set-your-password email}';

    protected $description = 'Grant back-office access to a staff member by email';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $role = (string) $this->option('role');

        if (! in_array($role, User::BACKOFFICE_ROLES, true)) {
            $this->error("'{$role}' is not a back-office role.");
            $this->line('Allowed: '.implode(', ', User::BACKOFFICE_ROLES));

            return self::FAILURE;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("'{$email}' is not a valid email address.");

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        $created = false;

        if ($user === null) {
            $user = User::create([
                'first_name' => Typed::filled($this->option('name')) ?? 'New',
                'last_name' => 'Team Member',
                'email' => $email,
                // Unguessable and never shown: they set their own via the code
                // below. A placeholder password would be a standing back door.
                'password' => bcrypt(Str::random(48)),
                'is_active' => true,
                'joined_at' => now(),
            ]);
            $created = true;
        }

        $previous = $user->role;
        $user->forceFill(['role' => $role])->save();

        $this->info(
            $created
                ? "Created {$email} with role {$role}."
                : "{$email}: {$previous} -> {$role}."
        );

        if ($created && ! $this->option('no-email')) {
            $this->sendSetupCode($user);
        }

        return self::SUCCESS;
    }

    /**
     * Reuse the existing reset-code flow so a new member picks their own
     * password. Best-effort: the account is already usable once they do a
     * normal "forgot password" themselves.
     */
    private function sendSetupCode(User $user): void
    {
        try {
            $code = random_int(100000, 999999);
            DB::table('password_reset_codes')->updateOrInsert(
                ['email' => $user->email],
                ['code' => $code, 'created_at' => now()],
            );

            Mail::raw(
                "Welcome to Hometown Workforce.\n\n"
                ."Your sign-in code is: {$code}\n\n"
                .'Go to '.rtrim((string) config('app.url'), '/').'/login, choose "Forgot password", '
                .'enter this code and pick a password of your own.',
                static fn (Message $m): Message => $m->to($user->email)->subject('Your Hometown Workforce access'),
            );
            $this->line("Sent a set-your-password code to {$user->email}.");
        } catch (Throwable $throwable) {
            $this->warn('Account is ready, but the email failed: '.$throwable->getMessage());
            $this->line('They can use "Forgot password" on the login page instead.');
        }
    }
}
