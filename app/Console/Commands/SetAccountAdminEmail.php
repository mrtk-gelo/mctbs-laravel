<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class SetAccountAdminEmail extends Command
{
    protected $signature = 'mctbs:set-account-admin-email {email? : Defaults to MCTBS_ACCADMIN_EMAIL}';

    protected $description = 'Set the Account Admin email to the official MCTBS email.';

    public function handle(): int
    {
        $email = (string) ($this->argument('email') ?: config('services.mctbs.accadmin_email'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid email or set MCTBS_ACCADMIN_EMAIL.');

            return self::FAILURE;
        }

        $role = Role::where('name', 'Account Admin')->firstOrFail();
        $accountAdmins = User::where('role_id', $role->role_id)->get();

        if ($accountAdmins->count() !== 1) {
            $this->error("Expected exactly one Account Admin, found {$accountAdmins->count()}.");

            return self::FAILURE;
        }

        if (User::where('email', $email)->whereKeyNot($accountAdmins->first()->getKey())->exists()) {
            $this->error('That email already belongs to another account.');

            return self::FAILURE;
        }

        $accountAdmins->first()->update(['email' => $email, 'email_verified_at' => now()]);
        $this->info("Account Admin email set to {$email}.");

        return self::SUCCESS;
    }
}
