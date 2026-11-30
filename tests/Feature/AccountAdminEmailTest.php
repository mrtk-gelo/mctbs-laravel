<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAccountAdmin(string $email): User
{
    return User::create([
        'role_id' => Role::where('name', 'Account Admin')->firstOrFail()->role_id,
        'first_name' => 'Account',
        'last_name' => 'Admin',
        'email' => $email,
        'password' => 'AccountAdmin123!',
        'is_active' => true,
    ]);
}

test('the account admin email can be set to the official MCTBS email', function () {
    $accountAdmin = makeAccountAdmin('old-account-admin@example.com');

    $this->artisan('mctbs:set-account-admin-email', ['email' => 'official@mctbs.test'])
        ->expectsOutput('Account Admin email set to official@mctbs.test.')
        ->assertSuccessful();

    expect($accountAdmin->fresh()->email)->toBe('official@mctbs.test');
});

test('the legacy Account Admin email is renamed without deleting the account', function () {
    $accountAdmin = makeAccountAdmin('sysadmin@mctbs.com');
    $migration = require database_path('migrations/2026_11_30_123022_rename_sysadmin_email_to_accadmin_email.php');

    $migration->up();

    $this->assertDatabaseHas('users', [
        'user_id' => $accountAdmin->user_id,
        'email' => 'accadmin@mctbs.com',
    ]);
});

test('the legacy Account Admin email migration refuses to overwrite an existing account', function () {
    $accountAdmin = makeAccountAdmin('sysadmin@mctbs.com');
    $otherAccount = User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Existing',
        'last_name' => 'Account',
        'email' => 'accadmin@mctbs.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);
    $migration = require database_path('migrations/2026_11_30_123022_rename_sysadmin_email_to_accadmin_email.php');

    expect(fn () => $migration->up())->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('users', [
        'user_id' => $accountAdmin->user_id,
        'email' => 'sysadmin@mctbs.com',
    ]);
    $this->assertDatabaseHas('users', [
        'user_id' => $otherAccount->user_id,
        'email' => 'accadmin@mctbs.com',
    ]);
});

test('the command defaults to MCTBS_ACCADMIN_EMAIL when no email is passed', function () {
    $accountAdmin = makeAccountAdmin('old-account-admin@example.com');
    config(['services.mctbs.accadmin_email' => 'from-config@mctbs.test']);

    $this->artisan('mctbs:set-account-admin-email')->assertSuccessful();

    expect($accountAdmin->fresh()->email)->toBe('from-config@mctbs.test');
});

test('the command refuses an email that belongs to another account', function () {
    $accountAdmin = makeAccountAdmin('old-account-admin@example.com');
    User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Taken',
        'last_name' => 'Owner',
        'email' => 'taken@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    $this->artisan('mctbs:set-account-admin-email', ['email' => 'taken@example.com'])->assertFailed();

    expect($accountAdmin->fresh()->email)->toBe('old-account-admin@example.com');
});
