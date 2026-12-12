<?php

use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\StorageVolumeArchiveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->accountAdmin = User::create([
        'role_id' => Role::query()->where('name', 'Account Admin')->value('role_id'),
        'first_name' => 'Account',
        'last_name' => 'Admin',
        'email' => 'account-admin@example.com',
        'password' => 'AccountAdmin123!',
        'is_active' => true,
    ]);
});

it('shows registered owners on the dashboard and recent backups on the backups page', function (): void {
    $this->freezeTime();
    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Harbor',
        'last_name' => 'Owner',
        'email' => 'harbor@example.com',
        'password' => 'OwnerPass123!',
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $owner->transientHouses()->create([
        'name' => 'Harbor House',
        'address' => '1 Bay Road',
        'city' => 'Manila',
        'contact_number' => '09170000000',
        'is_active' => true,
    ]);
    $inactiveOwner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Inactive',
        'last_name' => 'Owner',
        'email' => 'deactivated-owner@example.com',
        'password' => 'OwnerPass123!',
        'email_verified_at' => now(),
        'is_active' => false,
        'deactivated_at' => now(),
    ]);
    $acceptedOwner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Accepted',
        'last_name' => 'Owner',
        'email' => 'accepted-invitation@example.com',
        'password' => 'OwnerPass123!',
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $ownerRoleId = Role::query()->where('name', 'Owner')->value('role_id');
    $activeInvitation = Invitation::create([
        'invited_by' => $this->accountAdmin->user_id,
        'role_id' => $ownerRoleId,
        'email' => 'active-invitation@example.com',
        'token' => 'active-invitation-token',
        'expires_at' => now()->addHour(),
    ]);
    $expiredInvitation = Invitation::create([
        'invited_by' => $this->accountAdmin->user_id,
        'role_id' => $ownerRoleId,
        'email' => 'expired-invitation@example.com',
        'token' => 'expired-invitation-token',
        'expires_at' => now()->subMinute(),
    ]);
    $acceptedInvitation = Invitation::create([
        'invited_by' => $this->accountAdmin->user_id,
        'role_id' => $ownerRoleId,
        'email' => $acceptedOwner->email,
        'token' => 'accepted-invitation-token',
        'expires_at' => now()->addHour(),
    ]);

    Storage::fake('backups');
    $filename = 'database_20261025_110000_1234abcd.sql';
    Storage::disk('backups')->put($filename, 'sql-data');
    touch(
        Storage::disk('backups')->path($filename),
        Carbon::parse('2026-10-25 11:00:00', config('app.timezone'))->timestamp
    );

    $this->actingAs($this->accountAdmin)
        ->get(route('accadmin.dashboard'))
        ->assertSee('Registered Owners')
        ->assertSee('Harbor Owner')
        ->assertSee('harbor@example.com')
        ->assertSee('<td>1</td>', false)
        ->assertSee('Active')
        ->assertSee('Deactivate')
        ->assertSee('Pending Owner Invitations')
        ->assertSee('active-invitation@example.com')
        ->assertSee('expired-invitation@example.com')
        ->assertDontSee(route('accadmin.owners.invitations.resend', $acceptedInvitation), false)
        ->assertSee('disabled', false)
        ->assertSee('class="btn btn-outline btn-sm" disabled', false)
        ->assertSee('class="btn btn-primary btn-sm" >Resend Invitation', false)
        ->assertSee(route('accadmin.owners.invitations.resend', $activeInvitation), false)
        ->assertSee(route('accadmin.owners.invitations.resend', $expiredInvitation), false)
        ->assertDontSee('action="'.route('accadmin.owners.invitations.cancel', $activeInvitation).'"', false)
        ->assertDontSee('>Cancel</button>', false)
        ->assertSee('Deactivated Owners')
        ->assertSee('deactivated-owner@example.com')
        ->assertSee('Reactivate')
        ->assertSee('Invite an Owner')
        ->assertSee(route('accadmin.owners.index').'#invite-owner-modal', false)
        ->assertSee(route('accadmin.backups.store'), false)
        ->assertSee('Create Backup')
        ->assertDontSee(route('accadmin.owners.deactivated'), false)
        ->assertDontSee('Database backups');

    expect($inactiveOwner->fresh()->is_active)->toBeFalse();

    $this->get(route('accadmin.owners.index'))
        ->assertDontSee(route('accadmin.owners.invitations.resend', $acceptedInvitation), false);

    $this->get(route('accadmin.backups.index'))
        ->assertSee('Database backups')
        ->assertSee('Recent backups')
        ->assertSee(route('accadmin.backups.storage-download'), false)
        ->assertSee('Oct 25, 2026')
        ->assertSee('8 B')
        ->assertSee(route('accadmin.backups.download', $filename));
});

it('creates a backup from the dedicated backups page', function (): void {
    $filename = 'database_20261025_110000_1234abcd.sql';
    Storage::fake('backups');
    $backupService = Mockery::mock(DatabaseBackupService::class);
    $backupService->shouldReceive('create')->once()->andReturnUsing(function () use ($filename): string {
        Storage::disk('backups')->put($filename, 'sql-data');

        return $filename;
    });
    $backupService->shouldReceive('recent')->once()->andReturn([
        [
            'filename' => $filename,
            'created_at' => now(),
            'size' => '8 B',
        ],
    ]);
    $this->app->instance(DatabaseBackupService::class, $backupService);

    $this->actingAs($this->accountAdmin)
        ->post(route('accadmin.backups.store'))
        ->assertRedirect(route('accadmin.backups.index'))
        ->assertSessionHas('success', 'Database backup created.');

    Storage::disk('backups')->assertExists($filename);
    $this->get(route('accadmin.backups.index'))
        ->assertSee($filename)
        ->assertSee(route('accadmin.backups.download', $filename));
});

it('shows a useful error when backup creation fails', function (): void {
    $backupService = Mockery::mock(DatabaseBackupService::class);
    $backupService->shouldReceive('create')
        ->once()
        ->andThrow(new RuntimeException('The database backup failed. Check the application log.'));
    $this->app->instance(DatabaseBackupService::class, $backupService);

    $this->actingAs($this->accountAdmin)
        ->post(route('accadmin.backups.store'))
        ->assertRedirect(route('accadmin.backups.index'))
        ->assertSessionHas('error', 'The database backup failed. Check the application log.');
});

it('does not allow non-admins to view the backups page', function (): void {
    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Owner',
        'last_name' => 'Account',
        'email' => 'backup-page-owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('accadmin.backups.index'))
        ->assertForbidden();
});

it('downloads a private backup only for account admins', function (): void {
    Storage::fake('backups');
    $filename = 'database_20261025_110000_1234abcd.sql';
    Storage::disk('backups')->put($filename, 'sql-data');

    $this->actingAs($this->accountAdmin)
        ->get(route('accadmin.backups.download', $filename))
        ->assertDownload($filename);

    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Owner',
        'last_name' => 'Account',
        'email' => 'owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('accadmin.backups.download', $filename))
        ->assertForbidden();
});

it('downloads the full storage archive only for account admins', function (): void {
    $archivePath = tempnam(sys_get_temp_dir(), 'mctbs-storage-test-');
    if ($archivePath === false) {
        throw new RuntimeException('Unable to create the storage archive test file.');
    }

    file_put_contents($archivePath, 'archive');

    $storageArchive = Mockery::mock(StorageVolumeArchiveService::class);
    $storageArchive->shouldReceive('create')
        ->once()
        ->with(storage_path('app'))
        ->andReturn($archivePath);
    $this->app->instance(StorageVolumeArchiveService::class, $storageArchive);

    try {
        $this->actingAs($this->accountAdmin)
            ->post(route('accadmin.backups.storage-download'))
            ->assertDownload('mctbs-storage-backup.tar');
    } finally {
        if (is_file($archivePath)) {
            unlink($archivePath);
        }
    }

    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Owner',
        'last_name' => 'Account',
        'email' => 'storage-archive-owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->post(route('accadmin.backups.storage-download'))
        ->assertForbidden();
});

it('requires an account admin login to download the full storage archive', function (): void {
    $this->post(route('accadmin.backups.storage-download'))
        ->assertRedirect(route('login'));
});

it('shows an error when the full storage archive cannot be created', function (): void {
    $storageArchive = Mockery::mock(StorageVolumeArchiveService::class);
    $storageArchive->shouldReceive('create')
        ->once()
        ->with(storage_path('app'))
        ->andThrow(new RuntimeException('The application storage directory is unavailable.'));
    $this->app->instance(StorageVolumeArchiveService::class, $storageArchive);

    $this->actingAs($this->accountAdmin)
        ->post(route('accadmin.backups.storage-download'))
        ->assertRedirect(route('accadmin.backups.index'))
        ->assertSessionHas('error', 'The application storage directory is unavailable.');
});

it('rejects unsafe backup filenames', function (): void {
    $this->actingAs($this->accountAdmin)
        ->get(route('accadmin.backups.download', 'outside.sql'))
        ->assertNotFound();
});

it('reports when the configured database is not supported for backup', function (): void {
    Storage::fake('backups');
    config(['database.default' => 'sqlite']);

    $this->artisan('database:backup')
        ->expectsOutputToContain('Backups require a MySQL or MariaDB connection.')
        ->assertExitCode(1);

    expect(Storage::disk('backups')->files())->toBeEmpty();
});

it('does not allow non-admins to create backups', function (): void {
    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->value('role_id'),
        'first_name' => 'Owner',
        'last_name' => 'Account',
        'email' => 'owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->post(route('accadmin.backups.store'))
        ->assertForbidden();
});
