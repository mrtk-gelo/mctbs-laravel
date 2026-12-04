<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameAccountAdminEmail('sysadmin@mctbs.com', 'accadmin@mctbs.com');
    }

    public function down(): void
    {
        $this->renameAccountAdminEmail('accadmin@mctbs.com', 'sysadmin@mctbs.com');
    }

    private function renameAccountAdminEmail(string $currentEmail, string $newEmail): void
    {
        $accountAdminRoleId = DB::table('roles')
            ->where('name', 'Account Admin')
            ->value('role_id');

        if ($accountAdminRoleId === null) {
            return;
        }

        $accountAdminIds = DB::table('users')
            ->where('role_id', $accountAdminRoleId)
            ->where('email', $currentEmail)
            ->pluck('user_id');

        if ($accountAdminIds->isEmpty()) {
            return;
        }

        if (DB::table('users')
            ->where('email', $newEmail)
            ->whereNotIn('user_id', $accountAdminIds)
            ->exists()) {
            throw new RuntimeException("Cannot rename the Account Admin email because {$newEmail} already belongs to another account.");
        }

        DB::table('users')
            ->whereIn('user_id', $accountAdminIds)
            ->update(['email' => $newEmail]);
    }
};
