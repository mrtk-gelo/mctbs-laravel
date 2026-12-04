<?php

use App\Mail\PasswordResetLink;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

function createRecoveryUser(array $attributes = []): User
{
    return User::create(array_merge([
        'role_id' => Role::query()->where('name', 'Guest')->firstOrFail()->role_id,
        'first_name' => 'Recovery',
        'last_name' => 'Guest',
        'email' => 'recovery@example.com',
        'password' => 'ExistingPass123!',
        'is_active' => true,
    ], $attributes));
}

it('sends a designed reset email and gives the same confirmation for unknown addresses', function () {
    Mail::fake();
    $user = createRecoveryUser();

    $this->get(route('login'))
        ->assertSee('Forgot password?')
        ->assertSee(route('password.request'));

    $this->get(route('password.request'))
        ->assertSee('Enter the email address linked')
        ->assertSee('Send reset link');

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', 'If an active account exists for that email, a password reset link is on its way.');

    Mail::assertSent(PasswordResetLink::class, function (PasswordResetLink $mail) use ($user): bool {
        $mail->assertSeeInHtml('Reset password');
        $mail->assertSeeInText($mail->resetUrl);

        return $mail->hasTo($user->email);
    });

    $this->post(route('password.email'), ['email' => 'unknown@example.com'])
        ->assertSessionHas('status', 'If an active account exists for that email, a password reset link is on its way.');
    Mail::assertSent(PasswordResetLink::class, 1);
});

it('resets the password once and leaves the user signed out', function () {
    $user = createRecoveryUser();
    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertSee('New password')
        ->assertSee('Confirm new password')
        ->assertSee('Show new password')
        ->assertSee('data-password-requirements', false)
        ->assertSee('minlength="8" maxlength="15"', false)
        ->assertSee('8 to 15 characters')
        ->assertSee('At least one uppercase letter')
        ->assertSee('At least one lowercase letter')
        ->assertSee('At least one number')
        ->assertSee('At least one symbol')
        ->assertSee('data-auth-back', false);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewSecure1!',
        'password_confirmation' => 'NewSecure1!',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your password has been updated. You can now sign in.');

    expect(Hash::check('NewSecure1!', $user->fresh()->password))->toBeTrue();
    $this->assertGuest();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'Another1!X',
        'password_confirmation' => 'Another1!X',
    ])->assertSessionHasErrors('email');
    expect(Hash::check('NewSecure1!', $user->fresh()->password))->toBeTrue();
});

it('resets passwords only when they are 8 to 15 characters', function (string $password, bool $isAccepted) {
    $user = createRecoveryUser();
    $token = Password::createToken($user);

    $response = $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

    if ($isAccepted) {
        $response->assertRedirect(route('login'));
        expect(Hash::check($password, $user->fresh()->password))->toBeTrue();
    } else {
        $response->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors('password');
        expect(Hash::check('ExistingPass123!', $user->fresh()->password))->toBeTrue();
    }
})->with([
    '7 characters' => ['Abcde1!', false],
    '8 characters' => ['Abcdef1!', true],
    '15 characters' => ['Abcdefghijk1!XY', true],
    '16 characters' => ['Abcdefghijk1!XYZ', false],
]);

it('rejects weak reset passwords and prevents inactive accounts from resetting', function () {
    $user = createRecoveryUser();
    $token = Password::createToken($user);

    $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertSessionHasErrors('password');

    $inactiveUser = createRecoveryUser([
        'email' => 'inactive@example.com',
        'is_active' => false,
    ]);
    $inactiveToken = Password::createToken($inactiveUser);
    Mail::fake();

    $this->post(route('password.email'), ['email' => $inactiveUser->email])
        ->assertSessionHas('status', 'If an active account exists for that email, a password reset link is on its way.');
    Mail::assertNothingSent();

    $this->post(route('password.update'), [
        'token' => $inactiveToken,
        'email' => $inactiveUser->email,
        'password' => 'Another1!X',
        'password_confirmation' => 'Another1!X',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('ExistingPass123!', $inactiveUser->fresh()->password))->toBeTrue();
});
