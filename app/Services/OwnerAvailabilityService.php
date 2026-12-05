<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Refund;
use App\Models\TransientHouse;
use App\Models\User;
use App\Support\BookingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class OwnerAvailabilityService
{
    public const UNAVAILABLE_MESSAGE = 'This property is currently not accepting bookings.';

    public const ON_HOLD_MESSAGE = 'This property is temporarily unavailable while the owner account is inactive.';

    /** Booking states that represent an unresolved guest obligation. */
    public const PROTECTED_STATUSES = [
        BookingStatus::PENDING,
        BookingStatus::ACCEPTED,
        BookingStatus::CONFIRMED,
        BookingStatus::CHECKED_IN,
    ];

    public function lockOwnerForBooking(?int $ownerId, string $field = 'check_in'): User
    {
        $owner = $ownerId
            ? User::query()->whereKey($ownerId)->sharedLock()->first()
            : null;

        if (! $owner) {
            throw ValidationException::withMessages([
                $field => self::UNAVAILABLE_MESSAGE,
            ]);
        }

        return $owner;
    }

    /** Acquire the exclusive owner-row lock before checking deactivation blockers. */
    public function lockOwnerForDeactivation(int $ownerId): User
    {
        return User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
    }

    /** Reject booking actions when the freshly locked owner is inactive. */
    public function ensureAcceptingBookings(
        User $owner,
        string $field = 'check_in',
        string $message = self::UNAVAILABLE_MESSAGE
    ): void {
        if (! $owner->is_active) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    /**
     * Return a structured summary of outstanding obligations belonging only
     * to this owner's properties. Completed/cancelled/rejected bookings do not
     * block deactivation unless they still have a pending refund.
     *
     * @return array<string, int>
     */
    public function deactivationBlockers(User $owner): array
    {
        $houseIds = TransientHouse::query()
            ->where('owner_id', $owner->user_id)
            ->select('house_id');

        $bookingQuery = Booking::query()->whereHas('unit', function (Builder $unitQuery) use ($houseIds): void {
            $unitQuery->whereIn('house_id', $houseIds);
        });

        $counts = [];
        foreach (self::PROTECTED_STATUSES as $status) {
            $counts[$status] = (clone $bookingQuery)->where('status', $status)->count();
        }

        $pendingRefunds = Refund::query()
            ->where('refund_status', 'Pending')
            ->whereHas('booking', function (Builder $booking) use ($houseIds): void {
                $booking->whereNotIn('status', self::PROTECTED_STATUSES)
                    ->whereHas('unit', function (Builder $unit) use ($houseIds): void {
                        $unit->whereIn('house_id', $houseIds);
                    });
            })
            ->count();

        return [
            'pending_bookings' => $counts[BookingStatus::PENDING],
            'accepted_bookings' => $counts[BookingStatus::ACCEPTED],
            'confirmed_bookings' => $counts[BookingStatus::CONFIRMED],
            'checked_in_guests' => $counts[BookingStatus::CHECKED_IN],
            'pending_refunds' => $pendingRefunds,
        ];
    }

    /** Build a user-facing explanation with a next step for each obligation. */
    public function deactivationBlockedMessage(array $blockers): string
    {
        $items = [];

        if (($blockers['pending_bookings'] ?? 0) > 0) {
            $count = $blockers['pending_bookings'];
            $items[] = "{$count} pending booking(s) awaiting your response";
        }

        if (($blockers['accepted_bookings'] ?? 0) > 0) {
            $count = $blockers['accepted_bookings'];
            $items[] = "{$count} accepted booking awaiting downpayment";
        }

        if (($blockers['confirmed_bookings'] ?? 0) > 0) {
            $count = $blockers['confirmed_bookings'];
            $items[] = "{$count} confirmed booking(s) that still need to be accommodated";
        }

        if (($blockers['checked_in_guests'] ?? 0) > 0) {
            $count = $blockers['checked_in_guests'];
            $items[] = "{$count} guest currently checked in";
        }

        if (($blockers['pending_refunds'] ?? 0) > 0) {
            $count = $blockers['pending_refunds'];
            $items[] = "{$count} pending refund(s) that must be issued";
        }

        if ($items === []) {
            return 'You cannot deactivate your account yet. Please resolve all outstanding obligations first.';
        }

        $message = 'You cannot deactivate your account yet because you have: '.implode('; ', $items).'.';
        $guidance = [];

        if (($blockers['pending_bookings'] ?? 0) > 0) {
            $guidance[] = 'respond to pending booking requests';
        }
        if (($blockers['accepted_bookings'] ?? 0) > 0) {
            $guidance[] = 'verify the guest’s downpayment or cancel the booking';
        }
        if (($blockers['confirmed_bookings'] ?? 0) > 0) {
            $guidance[] = 'honor or properly resolve confirmed bookings';
        }
        if (($blockers['checked_in_guests'] ?? 0) > 0) {
            $guidance[] = 'complete checkout for checked-in guests';
        }
        if (($blockers['pending_refunds'] ?? 0) > 0) {
            $guidance[] = 'issue all pending refunds';
        }

        return $message.' Please '.implode('; ', $guidance).', then try again.';
    }
}
