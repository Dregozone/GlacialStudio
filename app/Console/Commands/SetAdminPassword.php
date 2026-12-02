<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

#[Signature('admin:password {email : The email address of the admin}')]
#[Description('Set the password an admin signs in to /admin/login with.')]
class SetAdminPassword extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $admin = User::query()->where('email', $email)->where('is_admin', true)->first();

        if ($admin === null) {
            $this->error("No admin found for email [{$email}].");

            return self::FAILURE;
        }

        $newPassword = password(
            label: 'New password',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < 12 ? 'Use at least 12 characters.' : null,
        );

        $admin->update(['password' => $newPassword]);

        $this->info("Password updated for admin [{$admin->email}].");

        return self::SUCCESS;
    }
}
