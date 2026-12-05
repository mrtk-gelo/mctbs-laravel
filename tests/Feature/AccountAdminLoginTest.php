<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createAccountAdminLoginTestUser(string $role, string $email, bool $isActive = true): User
{
    return User::create([
        'role_id' => Role::query()->where('name', $role)->firstOrFail()->role_id,
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => $email,
        'password' => Hash::make('ValidPassword123!'),
        'email_verified_at' => now(),
        'is_active' => $isActive,
    ]);
}

it('allows account admins to sign in through the dedicated account admin page', function (): void {
    $accountAdmin = createAccountAdminLoginTestUser('Account Admin', 'accadmin@mctbs.com');

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('data-page-loader', false)
        ->assertDontSee(route('accadmin.login'), false);

    $this->get(route('accadmin.login'))
        ->assertOk()
        ->assertDontSee('data-page-loader', false)
        ->assertSee('Welcome back, Admin')
        ->assertSee('Account Admin sign in')
        ->assertSee(route('accadmin.login.store'), false);

    $this->post(route('accadmin.login.store'), [
        'email' => $accountAdmin->email,
        'password' => 'ValidPassword123!',
    ])
        ->assertRedirect(route('accadmin.dashboard'))
        ->assertSessionHas('success', 'Welcome back, Admin!')
        ->assertSessionHas('page_loader_flow', 'login');

    $this->assertAuthenticatedAs($accountAdmin);

    $this->get(route('accadmin.dashboard'))
        ->assertOk()
        ->assertSee('data-page-loader', false)
        ->assertSee('Welcome back to')
        ->assertSee('data-minimum-duration="1500"', false)
        ->assertSee('Account Admin Dashboard')
        ->assertSee('class="topnav"', false)
        ->assertSee(route('accadmin.backups.index'), false)
        ->assertDontSee('aa-app', false)
        ->assertDontSee(route('accadmin.owners.deactivated'), false)
        ->assertSee('Invite an Owner')
        ->assertDontSee('Manage Owners')
        ->assertDontSee('Database backups');

    $this->get(route('accadmin.backups.index'))
        ->assertSee('Database backups')
        ->assertSee('Create backup');
});

it('rejects non-admin accounts from the dedicated account admin login', function (): void {
    $owner = createAccountAdminLoginTestUser('Owner', 'account-admin-login-denied@example.com');

    $this->from(route('accadmin.login'))
        ->post(route('accadmin.login.store'), [
            'email' => $owner->email,
            'password' => 'ValidPassword123!',
        ])
        ->assertRedirect(route('accadmin.login'))
        ->assertSessionHasErrors([
            'email' => 'This sign-in is for Account Admin accounts only.',
        ]);

    $this->assertGuest();
});

it('requires account admins to use the dedicated account admin login', function (): void {
    $accountAdmin = createAccountAdminLoginTestUser('Account Admin', 'account-admin-login@example.com');

    $this->from(route('login'))
        ->post(route('login'), [
            'email' => $accountAdmin->email,
            'password' => 'ValidPassword123!',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'email' => 'Account Admins must sign in through the dedicated Account Admin login page.',
        ]);

    $this->assertGuest();
});
