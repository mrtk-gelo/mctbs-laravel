<?php

use App\Models\Booking;
use App\Models\Feedback;
use App\Models\Invitation;
use App\Models\Review;
use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\Unit;
use App\Models\User;
use App\Support\BookingStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function makeFeedbackScenario(bool $walkIn = false): array
{
    static $scenarioNumber = 0;
    $scenarioNumber++;

    $owner = User::create([
        'role_id' => Role::query()->where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'House',
        'last_name' => 'Owner',
        'email' => 'feedback-owner-'.$scenarioNumber.'@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Quiet Mountain House',
        'address' => '10 Test Road',
        'city' => 'Baguio',
        'contact_number' => '5552000',
        'is_active' => true,
    ]);
    $unit = Unit::create([
        'house_id' => $house->house_id,
        'unit_type' => 'Family Room',
        'capacity' => 4,
        'price' => 1800,
        'status' => 'Available',
    ]);
    $guest = $walkIn ? null : User::create([
        'role_id' => Role::query()->where('name', 'Guest')->firstOrFail()->role_id,
        'first_name' => 'Feedback',
        'last_name' => 'Guest',
        'email' => 'feedback-guest-'.$scenarioNumber.'@example.com',
        'password' => 'GuestPass123!',
        'is_active' => true,
    ]);
    $token = 'feedback-token-for-tests-'.$scenarioNumber;
    $booking = Booking::create([
        'user_id' => $guest?->user_id,
        'walk_in_email' => $walkIn ? 'walk-in@example.com' : null,
        'unit_id' => $unit->unit_id,
        'check_in' => now()->subDays(2),
        'check_out' => now()->subDay(),
        'adult_count' => 1,
        'child_count' => 0,
        'total_price' => 1800,
        'booking_reference' => 'MCTBS-'.str_pad((string) (100 + $scenarioNumber), 6, '0', STR_PAD_LEFT),
        'status' => BookingStatus::CHECKED_IN,
        'feedback_token' => hash('sha256', $token),
        'feedback_token_expires_at' => now()->addDays(7),
    ]);

    return compact('owner', 'house', 'unit', 'guest', 'booking', 'token');
}

it('accepts a valid rating and comment once and displays a professional success state', function () {
    ['owner' => $owner, 'guest' => $guest, 'unit' => $unit, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();

    $feedbackPage = $this->actingAs($guest)
        ->get(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]));
    $feedbackPage
        ->assertSee('Service')
        ->assertSee('Room / Accommodation')
        ->assertSee('Environment')
        ->assertSee('Overall Experience')
        ->assertSee('1 = Poor · 2 = Fair · 3 = Average · 4 = Good · 5 = Excellent')
        ->assertSee('Share what went well')
        ->assertSee('Submit feedback')
        ->assertSee('feedback-rating-option', false)
        ->assertSee('name="service_rating"', false)
        ->assertSee('name="accommodation_rating"', false)
        ->assertSee('name="environment_rating"', false)
        ->assertSee('name="rating"', false);
    expect(substr_count($feedbackPage->getContent(), '1 = Poor · 2 = Fair · 3 = Average · 4 = Good · 5 = Excellent'))
        ->toBe(1);

    $this->post(route('guest.feedback.store', ['booking' => $booking->booking_id, 'token' => $token]), [
        'service_rating' => 4,
        'accommodation_rating' => 3,
        'environment_rating' => 2,
        'rating' => 5,
        'comment' => 'Lovely <b>stay</b>.',
    ])->assertRedirect(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]))
        ->assertSessionHas('success', 'Thank you for sharing your feedback.');

    $review = Review::query()->where('booking_id', $booking->booking_id)->firstOrFail();
    expect($review->rating)->toBe(5)
        ->and($review->service_rating)->toBe(4)
        ->and($review->accommodation_rating)->toBe(3)
        ->and($review->environment_rating)->toBe(2);

    $this->get(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]))
        ->assertSee('Thank you for sharing your feedback.')
        ->assertSee('5 / 5')
        ->assertSee('Service')
        ->assertSee('4 / 5')
        ->assertSee('Room / Accommodation')
        ->assertSee('3 / 5')
        ->assertSee('Environment')
        ->assertSee('2 / 5')
        ->assertSee('Lovely &lt;b&gt;stay&lt;/b&gt;', false)
        ->assertDontSee('<b>stay</b>', false);

    $this->get(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]))
        ->assertSee('already been used')
        ->assertDontSee('name="rating"', false);

    $this->get(route('public.unit', $unit))
        ->assertSee('Service')
        ->assertSee('Room / Accommodation')
        ->assertSee('Environment')
        ->assertSee('Overall Experience');

    $this->actingAs($owner)
        ->get(route('owner.bookings.show', $booking->booking_id))
        ->assertSee('Service')
        ->assertSee('Room / Accommodation')
        ->assertSee('Environment')
        ->assertSee('Overall Experience');
});

it('rejects missing and invalid category ratings', function () {
    ['guest' => $guest, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();
    $url = route('guest.feedback.store', ['booking' => $booking->booking_id, 'token' => $token]);

    $this->actingAs($guest)
        ->post($url, ['rating' => 5])
        ->assertSessionHasErrors(['service_rating', 'accommodation_rating', 'environment_rating']);

    $this->post($url, [
        'service_rating' => 0,
        'accommodation_rating' => 6,
        'environment_rating' => 'Excellent',
        'rating' => 5,
    ])->assertSessionHasErrors(['service_rating', 'accommodation_rating', 'environment_rating']);

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();
});

it('rejects expired links and avoids revealing walk-in booking details for invalid links', function () {
    ['guest' => $guest, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();
    $booking->update(['feedback_token_expires_at' => now()->subMinute()]);

    $this->actingAs($guest)
        ->get(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]))
        ->assertSee('This feedback link has expired.')
        ->assertDontSee('name="rating"', false);

    $this->post(route('guest.feedback.store', ['booking' => $booking->booking_id, 'token' => $token]), [
        'service_rating' => 4,
        'accommodation_rating' => 4,
        'environment_rating' => 4,
        'rating' => 4,
        'comment' => 'Too late.',
    ])->assertSessionHasErrors('feedback');
    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();

    ['house' => $walkInHouse, 'booking' => $walkInBooking] = makeFeedbackScenario(walkIn: true);
    $this->get(route('guest.feedback.show', [
        'booking' => $walkInBooking->booking_id,
        'token' => 'incorrect-token',
    ]))->assertSee('This feedback link is invalid or has expired.')
        ->assertDontSee($walkInHouse->name);
});

it('does not disclose a used review for an invalid feedback token', function () {
    ['guest' => $guest, 'unit' => $unit, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();
    Review::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 4,
        'comment' => 'Already submitted.',
    ]);

    $this->actingAs($guest)
        ->get(route('guest.feedback.show', [
            'booking' => $booking->booking_id,
            'token' => 'not-the-token',
        ]))->assertSee('This feedback link is invalid or has expired.')
        ->assertDontSee('already been used');

    $this->get(route('guest.feedback.show', [
        'booking' => $booking->booking_id,
        'token' => $token,
    ]))->assertSee('Overall Experience')
        ->assertSee('4 / 5')
        ->assertDontSee('Room / Accommodation');
});

it('rejects category ratings outside the supported range when saving directly', function () {
    ['guest' => $guest, 'unit' => $unit, 'booking' => $booking] = makeFeedbackScenario();
    $reviewAttributes = [
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 4,
        'service_rating' => 4,
        'accommodation_rating' => 4,
        'environment_rating' => 4,
    ];

    foreach (['service_rating', 'accommodation_rating', 'environment_rating'] as $ratingField) {
        expect(fn () => Review::create([...$reviewAttributes, $ratingField => 6]))
            ->toThrow(ValidationException::class);
    }

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();
});

it('allows the owner to remove ratings and feedback and revokes the feedback link', function () {
    ['owner' => $owner, 'guest' => $guest, 'unit' => $unit, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();

    Review::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 1,
        'service_rating' => 1,
        'accommodation_rating' => 1,
        'environment_rating' => 1,
        'comment' => 'Malicious current feedback.',
    ]);
    Feedback::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 1,
        'review' => 'Malicious legacy feedback.',
        'status' => 'Submitted',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.bookings.show', $booking->booking_id))
        ->assertSee('Remove Feedback')
        ->assertSee('Malicious current feedback.')
        ->assertSee('Malicious legacy feedback.');

    $this->delete(route('owner.bookings.feedback.destroy', $booking->booking_id))
        ->assertRedirect()
        ->assertSessionHas('success', 'The guest feedback and ratings were removed.');

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse()
        ->and(Feedback::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();

    $booking->refresh();
    expect($booking->feedback_token)->toBeNull()
        ->and($booking->feedback_token_expires_at)->toBeNull();

    $this->actingAs($owner)
        ->get(route('owner.bookings.show', $booking->booking_id))
        ->assertDontSee('Malicious current feedback.')
        ->assertDontSee('Malicious legacy feedback.')
        ->assertDontSee('Remove Feedback');

    $this->get(route('public.unit', $unit))
        ->assertDontSee('Malicious current feedback.')
        ->assertDontSee('Malicious legacy feedback.');

    $this->actingAs($guest)
        ->get(route('guest.feedback.show', ['booking' => $booking->booking_id, 'token' => $token]))
        ->assertSee('This feedback link is invalid or has expired.');
});

it('prevents owners from removing feedback on another owner property', function () {
    ['booking' => $booking] = makeFeedbackScenario();
    ['owner' => $otherOwner] = makeFeedbackScenario();

    $this->actingAs($otherOwner)
        ->delete(route('owner.bookings.feedback.destroy', $booking->booking_id))
        ->assertNotFound();

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();
});

it('allows assigned staff to remove feedback for their house', function () {
    ['owner' => $owner, 'house' => $house, 'guest' => $guest, 'unit' => $unit, 'booking' => $booking, 'token' => $token] = makeFeedbackScenario();
    Review::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 2,
        'comment' => 'Keep this feedback.',
    ]);
    Feedback::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 2,
        'review' => 'Keep this legacy feedback.',
        'status' => 'Submitted',
    ]);

    $staffRoleId = Role::query()->where('name', 'Staff')->firstOrFail()->role_id;
    $staff = User::create([
        'role_id' => $staffRoleId,
        'first_name' => 'Property',
        'last_name' => 'Staff',
        'email' => 'feedback-staff@example.com',
        'password' => 'StaffPass123!',
        'is_active' => true,
    ]);
    Invitation::create([
        'invited_by' => $owner->user_id,
        'house_id' => $house->house_id,
        'role_id' => $staffRoleId,
        'email' => $staff->email,
        'token' => 'feedback-staff-assignment',
        'used_at' => now(),
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($staff)
        ->get(route('staff.bookings.show', $booking->booking_id))
        ->assertSee('Remove Feedback');

    $this->delete(route('staff.bookings.feedback.destroy', $booking->booking_id))
        ->assertRedirect()
        ->assertSessionHas('success', 'The guest feedback and ratings were removed.');

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse()
        ->and(Feedback::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();

    $booking->refresh();
    expect($booking->feedback_token)->toBeNull()
        ->and($booking->feedback_token_expires_at)->toBeNull();
});

it('prevents staff from removing feedback for another owner property', function () {
    ['booking' => $booking] = makeFeedbackScenario();
    ['owner' => $owner, 'house' => $house] = makeFeedbackScenario();

    $staffRoleId = Role::query()->where('name', 'Staff')->firstOrFail()->role_id;
    $staff = User::create([
        'role_id' => $staffRoleId,
        'first_name' => 'Property',
        'last_name' => 'Staff',
        'email' => 'other-house-feedback-staff@example.com',
        'password' => 'StaffPass123!',
        'is_active' => true,
    ]);
    Invitation::create([
        'invited_by' => $owner->user_id,
        'house_id' => $house->house_id,
        'role_id' => $staffRoleId,
        'email' => $staff->email,
        'token' => 'other-house-feedback-staff-assignment',
        'used_at' => now(),
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($staff)
        ->delete(route('staff.bookings.feedback.destroy', $booking->booking_id))
        ->assertNotFound();

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeFalse();
});

it('prevents guests from removing feedback', function () {
    ['guest' => $guest, 'unit' => $unit, 'booking' => $booking] = makeFeedbackScenario();
    Review::create([
        'booking_id' => $booking->booking_id,
        'unit_id' => $unit->unit_id,
        'user_id' => $guest->user_id,
        'rating' => 2,
        'comment' => 'Keep this feedback.',
    ]);

    $this->actingAs($guest)
        ->delete(route('owner.bookings.feedback.destroy', $booking->booking_id))
        ->assertForbidden();

    expect(Review::query()->where('booking_id', $booking->booking_id)->exists())->toBeTrue();
});
