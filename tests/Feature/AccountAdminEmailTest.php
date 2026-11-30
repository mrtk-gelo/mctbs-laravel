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
