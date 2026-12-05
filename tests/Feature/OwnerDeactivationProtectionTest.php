<?php

use App\Livewire\Guest\BookingForm;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingService;
use App\Services\BookingWorkflowService;
use App\Services\OwnerAvailabilityService;
use App\Support\BookingStatus;
use App\Support\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function protectionScenario(string $suffix = 'a'): array
{
    $owner = User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Protected', 'last_name' => 'Owner',
        'email' => "protect-owner-{$suffix}@example.com",
        'password' => 'Password123!',
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $guest = User::create([
        'role_id' => Role::where('name', 'Guest')->firstOrFail()->role_id,
        'first_name' => 'Protected', 'last_name' => 'Guest',
        'email' => "protect-guest-{$suffix}@example.com",
        'password' => 'Password123!',
        'is_active' => true,
    ]);
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id, 'name' => "Protect House {$suffix}",
        'address' => '1 Protect Road', 'city' => 'Baguio',
        'contact_number' => '5559000', 'is_active' => true,
    ]);
    $unit = Unit::create([
        'house_id' => $house->house_id, 'unit_type' => 'Protect Room',
        'capacity' => 2, 'price' => 1800, 'status' => 'Available',
    ]);

    return compact('owner', 'guest', 'house', 'unit');
}

function protectionBooking(Unit $unit, User $guest, string $status): Booking
{
    return Booking::create([
        'user_id' => $guest->user_id, 'unit_id' => $unit->unit_id,
        'check_in' => now()->addDays(5), 'check_out' => now()->addDays(7),
        'adult_count' => 1, 'child_count' => 0, 'total_price' => 3600,
        'status' => $status,
    ]);
}

function attemptSelfDeactivation($test, User $owner)
{
    return $test->actingAs($owner)
        ->from(route('profile.security'))
        ->post(route('profile.deactivate'), ['current_password' => 'Password123!']);
}

function protectionBookingData(): array
{
    return [
        'check_in' => now()->addDays(5)->toDateString(),
        'check_out' => now()->addDays(7)->toDateString(),
        'adult_count' => 1,
        'child_count' => 0,
        'guests' => [['full_name' => 'Protected Guest']],
    ];
}

test('owner cannot deactivate while protected bookings exist', function (string $status) {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $booking = protectionBooking($unit, $guest, $status);

    attemptSelfDeactivation($this, $owner)
        ->assertRedirect(route('profile.security'))
        ->assertSessionHasErrors('deactivation')
        ->assertSessionHas('deactivation_blockers');

    expect(session('errors')->first('deactivation'))->toContain('You cannot deactivate your account yet')
        ->and($owner->fresh()->is_active)->toBeTrue()
        ->and($owner->fresh()->deactivated_at)->toBeNull()
        ->and($booking->fresh()->status)->toBe($status);
})->with([
    'pending' => BookingStatus::PENDING,
    'accepted' => BookingStatus::ACCEPTED,
    'confirmed' => BookingStatus::CONFIRMED,
    'checked in' => BookingStatus::CHECKED_IN,
]);

test('the deactivation message lists each obligation with guidance', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    protectionBooking($unit, $guest, BookingStatus::ACCEPTED);
    protectionBooking($unit, $guest, BookingStatus::CHECKED_IN);

    attemptSelfDeactivation($this, $owner);

    $message = session('errors')->first('deactivation');
    expect($message)->toContain('1 accepted booking awaiting downpayment')
        ->and($message)->toContain('1 guest currently checked in')
        ->and($message)->toContain('verify the guest’s downpayment or cancel')
        ->and($message)->toContain('complete checkout');
});

test('historical bookings do not block deactivation', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    foreach ([BookingStatus::COMPLETED, BookingStatus::CHECKED_OUT, BookingStatus::CANCELLED, BookingStatus::REJECTED] as $status) {
        protectionBooking($unit, $guest, $status);
    }

    attemptSelfDeactivation($this, $owner)->assertRedirect(route('login'));

    expect($owner->fresh()->is_active)->toBeFalse()
        ->and($owner->fresh()->deactivated_by)->toBe($owner->user_id);
});

test('a pending refund on a completed booking blocks deactivation until it is issued', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $booking = protectionBooking($unit, $guest, BookingStatus::COMPLETED);
    $payment = Payment::create([
        'booking_id' => $booking->booking_id, 'payment_method' => 'GCash', 'amount' => 3600,
        'payment_status' => PaymentStatus::VERIFIED, 'payment_date' => now(),
    ]);
    $refund = Refund::create([
        'booking_id' => $booking->booking_id, 'payment_id' => $payment->payment_id,
        'amount' => 720, 'reason' => 'Discount refund', 'refund_status' => 'Pending',
        'created_at' => now(),
    ]);

    attemptSelfDeactivation($this, $owner)->assertSessionHasErrors('deactivation');
    expect(session('errors')->first('deactivation'))->toContain('1 pending refund')
        ->and($owner->fresh()->is_active)->toBeTrue();

    $refund->update(['refund_status' => 'Refunded', 'processed_at' => now()]);

    attemptSelfDeactivation($this, $owner)->assertRedirect(route('login'));
    expect($owner->fresh()->is_active)->toBeFalse();
});

test('another owner’s bookings never block deactivation', function () {
    ['owner' => $owner] = protectionScenario('one');
    ['unit' => $otherUnit, 'guest' => $otherGuest] = protectionScenario('two');
    protectionBooking($otherUnit, $otherGuest, BookingStatus::CONFIRMED);

    attemptSelfDeactivation($this, $owner)->assertRedirect(route('login'));
    expect($owner->fresh()->is_active)->toBeFalse();
});

test('a stale owner session cannot bypass the check', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $this->actingAs($owner);
    // A booking lands after the session user was loaded.
    protectionBooking($unit, $guest, BookingStatus::PENDING);

    $this->from(route('profile.security'))
        ->post(route('profile.deactivate'), ['current_password' => 'Password123!'])
        ->assertSessionHasErrors('deactivation');
    expect($owner->fresh()->is_active)->toBeTrue();
});

test('guests cannot create bookings against an inactive owner and nothing is left behind', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $owner->update(['is_active' => false]);

    try {
        app(BookingService::class)->createBooking($guest, $unit, protectionBookingData());
        $this->fail('The booking was accepted for an inactive owner.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['check_in'][0])->toBe(OwnerAvailabilityService::UNAVAILABLE_MESSAGE);
    }

    $this->assertDatabaseCount('bookings', 0);
    $this->assertDatabaseCount('booking_guests', 0);
    $this->assertDatabaseCount('notifications', 0);
});

test('a booking form opened before deactivation is rejected safely on submit', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $this->actingAs($guest);

    $component = Livewire::test(BookingForm::class, ['unit' => $unit])
        ->set('checkIn', now()->addDays(3)->toDateString())
        ->set('checkOut', now()->addDays(5)->toDateString())
        ->set('ackPolicy', true);

    $owner->update(['is_active' => false]);

    $component->call('submit')
        ->assertHasErrors('checkIn')
        ->assertSee(OwnerAvailabilityService::UNAVAILABLE_MESSAGE)
        ->assertNoRedirect();

    $this->assertDatabaseCount('bookings', 0);
});

test('the booking page cannot be opened for an inactive owner', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $owner->update(['is_active' => false]);

    $this->actingAs($guest)->get(route('guest.book', $unit))->assertNotFound();
});

test('a request cannot be accepted once the owner is inactive and no calendar hold is created', function () {
    Mail::fake();
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $booking = app(BookingService::class)->createBooking($guest, $unit, protectionBookingData());
    $owner->update(['is_active' => false]);

    expect(fn () => app(BookingWorkflowService::class)->accept($owner, $booking->booking_id))
        ->toThrow(ValidationException::class);

    expect($booking->fresh()->status)->toBe(BookingStatus::PENDING)
        ->and($booking->fresh()->accepted_at)->toBeNull();
    $this->assertDatabaseCount('unit_availability', 0);
    Mail::assertNothingSent();
});

test('payments are not taken and bookings are not confirmed for an inactive owner', function () {
    Mail::fake();
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $workflow = app(BookingWorkflowService::class);
    $booking = app(BookingService::class)->createBooking($guest, $unit, protectionBookingData());
    $workflow->accept($owner, $booking->booking_id);
    $payment = $workflow->submitPayment($guest, $booking->booking_id, [
        'payment_method' => 'GCash', 'amount' => $booking->downpaymentAmount(),
    ]);

    $owner->update(['is_active' => false]);

    expect(fn () => $workflow->reviewPayment($owner, $payment->payment_id, PaymentStatus::VERIFIED, null))
        ->toThrow(ValidationException::class);
    expect($payment->fresh()->payment_status)->toBe(PaymentStatus::UNDER_REVIEW)
        ->and($booking->fresh()->status)->toBe(BookingStatus::ACCEPTED);

    $payment->update(['payment_status' => PaymentStatus::CANCELLED]);
    expect(fn () => $workflow->submitPayment($guest, $booking->booking_id, [
        'payment_method' => 'GCash', 'amount' => $booking->downpaymentAmount(),
    ]))->toThrow(ValidationException::class);
    expect($booking->payments()->count())->toBe(1);
});

test('ordering: booking first blocks deactivation, deactivation first blocks booking', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario('first');
    app(BookingService::class)->createBooking($guest, $unit, protectionBookingData());
    attemptSelfDeactivation($this, $owner)->assertSessionHasErrors('deactivation');
    expect($owner->fresh()->is_active)->toBeTrue()
        ->and(Booking::count())->toBe(1);

    ['owner' => $owner2, 'unit' => $unit2, 'guest' => $guest2] = protectionScenario('second');
    attemptSelfDeactivation($this, $owner2)->assertRedirect(route('login'));
    expect(fn () => app(BookingService::class)->createBooking($guest2, $unit2, protectionBookingData()))
        ->toThrow(ValidationException::class);
    expect(Booking::count())->toBe(1);
});

test('admin deactivation does not cancel existing bookings', function () {
    ['owner' => $owner, 'unit' => $unit, 'guest' => $guest] = protectionScenario();
    $admin = User::create([
        'role_id' => Role::where('name', 'Account Admin')->firstOrFail()->role_id,
        'first_name' => 'Admin', 'last_name' => 'User', 'email' => 'protect-admin@example.com',
        'password' => 'Password123!', 'email_verified_at' => now(), 'is_active' => true,
    ]);
    $booking = protectionBooking($unit, $guest, BookingStatus::CONFIRMED);

    $this->actingAs($admin)
        ->post(route('accadmin.owners.deactivate', $owner->user_id))
        ->assertRedirect(route('accadmin.owners.index'));

    expect($owner->fresh()->is_active)->toBeFalse()
        ->and($booking->fresh()->status)->toBe(BookingStatus::CONFIRMED);
});

test('booking creation takes a shared lock on the owner row', function () {
    ['unit' => $unit, 'guest' => $guest] = protectionScenario();
    DB::enableQueryLog();

    app(BookingService::class)->createBooking($guest, $unit, protectionBookingData());

    $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
    expect($sql)->toMatch('/from [`"]users[`"].*(for share|lock in share mode)/is');
})->skip(fn () => DB::getDriverName() === 'sqlite', 'SQLite does not emit row locks.');

test('owner deactivation takes an exclusive lock on the owner row', function () {
    ['owner' => $owner] = protectionScenario();
    DB::enableQueryLog();

    attemptSelfDeactivation($this, $owner);

    $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
    expect($sql)->toMatch('/from [`"]users[`"].*for update/is');
})->skip(fn () => DB::getDriverName() === 'sqlite', 'SQLite does not emit row locks.');
