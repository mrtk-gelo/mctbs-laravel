<?php

namespace App\Http\Controllers;

use App\Mail\PropertyInquiry;
use App\Models\Booking;
use App\Models\TransientHouse;
use App\Models\Unit;
use App\Services\AssistanceService;
use App\Support\BookingStatus;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicController extends Controller
{
    public function home(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $houses = $this->availableHouses($search)->limit(4)->get();
        $data = [
            'houses' => $houses->take(3),
            'hasMoreHouses' => $houses->count() > 3,
            'search' => $search,
        ];

        if ($request->ajax()) {
            return view('public.partials.transient-results', $data);
        }

        return view('public.home', $data);
    }

    public function transients(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $houses = $this->availableHouses($search)->get();

        $data = [
            'houses' => $houses,
            'search' => $search,
        ];

        if ($request->ajax()) {
            return view('public.partials.transient-results', $data);
        }

        return view('public.transients', $data);
    }

    private function availableHouses(string $search): Builder
    {
        return TransientHouse::query()
            ->with('owner')
            ->withCount([
                'units' => fn ($q) => $q->where('status', 'Available')->whereNull('archived_at'),
            ])
            ->withMin([
                'units as min_price' => fn ($q) => $q->where('status', 'Available')->whereNull('archived_at'),
            ], 'price')
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->whereHas('owner', fn ($query) => $query->where('is_active', true))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('barangay', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest('house_id');
    }

    private function ensurePublicUnit(Unit $unit): void
    {
        abort_unless(
            $unit->status === 'Available' &&
            $unit->archived_at === null &&
            $unit->house &&
            $unit->house->is_active &&
            $unit->house->archived_at === null &&
            $unit->house->owner()->where('is_active', true)->exists(),
            404
        );
    }

    public function house(TransientHouse $house): View
    {
        abort_unless($house->is_active && $house->archived_at === null, 404);
        abort_unless($house->owner()->where('is_active', true)->exists(), 404);

        $house->load('owner');

        $units = $house->units()
            ->with('photos')
            ->where('status', 'Available')
            ->whereNull('archived_at')
            ->orderBy('price')
            ->get();

        return view('public.house', [
            'house' => $house,
            'units' => $units,
            'reviews' => collect(),
            'avgRating' => null,
        ]);
    }

    public function unitQuestion(Request $request, Unit $unit, AssistanceService $assistance): RedirectResponse
    {
        $this->ensurePublicUnit($unit);
        $data = $request->validate([
            'question' => ['required', 'string', 'max:5000'],
        ]);
        $question = trim($data['question']);
        $unitAnswer = $assistance->answerUnitQuestion($unit, $question);
        if ($unitAnswer !== null) {
            return back()->with('unitFaqAnswer', [
                'question' => $question,
                'answer' => $unitAnswer,
                'related_url' => null,
            ]);
        }

        $faq = $assistance->findFaq($unit->house_id, $question, $unit->unit_id);

        if ($faq === null) {
            if ($request->user() === null && ! $request->session()->has('url.intended')) {
                $request->session()->put(
                    'url.intended',
                    route('public.unit', $unit).'?'.http_build_query(['question' => $question]).'#unit-chat'
                );
            }

            return back()
                ->with('unitFaqQuestion', $question)
                ->with('unitFaqUnanswered', true);
        }

        return back()->with('unitFaqAnswer', [
            'question' => $question,
            'answer' => $faq->answer,
            'related_url' => $faq->related_url,
        ]);
    }

    public function unit(Unit $unit): View
    {
        $this->ensurePublicUnit($unit);

        $unit->load(['house', 'photos', 'reviews.guest', 'reviews.booking.guests']);
        $today = Carbon::today('Asia/Manila');
        $reviews = $unit->reviews->sortByDesc('created_at')->values();
        $availability = $unit->availability()
            ->whereDate('date', '>=', $today->toDateString())
            ->get();
        $blocked = $availability->mapWithKeys(
            fn ($entry) => [$entry->date->toDateString() => strtoupper($entry->status)]
        );
        $blockedNotes = $availability->mapWithKeys(
            fn ($entry) => [$entry->date->toDateString() => strtoupper($entry->status) === 'BOOKED'
                ? 'This date is already booked.'
                : $entry->note]
        );
        $reservedBookings = Booking::query()
            ->where('unit_id', $unit->unit_id)
            ->whereIn('status', [BookingStatus::ACCEPTED, BookingStatus::CONFIRMED, BookingStatus::CHECKED_IN])
            ->where(function ($query) use ($today): void {
                $query->whereHas('stays', fn ($stayQuery) => $stayQuery
                    ->whereDate('check_out', '>', $today->toDateString()))
                    ->orWhere(function ($legacyQuery) use ($today): void {
                        $legacyQuery->doesntHave('stays')
                            ->whereDate('check_out', '>', $today->toDateString());
                    });
            })
            ->with('stays')
            ->get();
        $checkoutDates = [];
        $checkInDates = [];

        foreach ($reservedBookings as $booking) {
            foreach ($booking->stayRanges() as $stayRange) {
                $checkIn = Carbon::parse($stayRange['check_in'])->startOfDay();
                $checkOut = Carbon::parse($stayRange['check_out'])->startOfDay();
                if ($checkOut->lte($today->copy()->startOfDay())) {
                    continue;
                }

                $checkInDates[$checkIn->toDateString()] = true;
                $lastReservedDate = $checkOut->copy()->subDay();
                $checkoutDates[$checkOut->toDateString()] = true;
                if ($lastReservedDate->lt($checkIn)) {
                    continue;
                }

                $reservedDates = CarbonPeriod::create(
                    $checkIn->copy()->max($today->copy()->startOfDay()),
                    '1 day',
                    $lastReservedDate
                );
                foreach ($reservedDates as $date) {
                    $dateKey = $date->toDateString();
                    $blocked[$dateKey] = 'BOOKED';
                    $blockedNotes[$dateKey] = 'The reservation is confirmed for this date.';
                }
            }
        }

        return view('public.unit', [
            'unit' => $unit,
            'reviews' => $reviews,
            'averageRating' => $reviews->avg('rating'),
            'reviewCount' => $reviews->count(),
            'calendarToday' => $today,
            'checkoutDates' => $checkoutDates,
            'checkInDates' => $checkInDates,
            'unitDetails' => [
                [
                    'icon' => 'fa-users',
                    'label' => 'Capacity',
                    'value' => 'Standard '.$unit->capacity.' guests; max '.($unit->maximum_capacity ?? $unit->capacity).' counted guests',
                ],
                ...((int) ($unit->maximum_capacity ?? $unit->capacity) > (int) $unit->capacity ? [[
                    'icon' => 'fa-user-plus',
                    'label' => 'Extra guest fee',
                    'value' => '₱'.number_format((float) $unit->extra_guest_fee, 2).' per guest per night above standard capacity',
                ]] : []),
                ...($unit->child_free_through_age === null ? [] : [[
                    'icon' => 'fa-child',
                    'label' => 'Free child age',
                    'value' => 'Age '.$unit->child_free_through_age.' and under; not counted toward capacity',
                ]]),
                [
                    'icon' => 'fa-bed',
                    'label' => 'Unit Type',
                    'value' => $unit->unit_type,
                ],
                [
                    'icon' => 'fa-money-bill',
                    'label' => 'Price',
                    'value' => '₱'.number_format($unit->price, 2).' / night',
                ],
                [
                    'icon' => 'fa-circle-check',
                    'label' => 'Status',
                    'value' => $unit->status,
                ],
            ],
            'blocked' => $blocked->all(),
            'blockedNotes' => $blockedNotes->all(),
        ]);
    }

    public function sendInquiry(Request $request, Unit $unit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        abort_unless(
            $unit->status === 'Available'
                && $unit->archived_at === null
                && $unit->house
                && $unit->house->is_active
                && $unit->house->archived_at === null
                && $unit->house->owner()->where('is_active', true)->exists(),
            404
        );

        $this->emailInquiryToOwner($data, $unit->house, $unit);

        return back()->with('success', 'Your inquiry has been sent to the property owner.');
    }

    public function sendHouseInquiry(Request $request, TransientHouse $house): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        abort_unless(
            $house->is_active
                && $house->archived_at === null
                && $house->owner()->where('is_active', true)->exists(),
            404
        );

        $this->emailInquiryToOwner($data, $house);

        return back()->with('success', 'Your inquiry has been sent to the property owner.');
    }

    /**
     * @param  array{name: string, email: string, message: string}  $data
     */
    private function emailInquiryToOwner(array $data, TransientHouse $house, ?Unit $unit = null): void
    {
        $owner = $house->owner;
        if (! $owner) {
            throw ValidationException::withMessages([
                'inquiry' => 'This property does not currently have a contact email.',
            ]);
        }

        try {
            Mail::to($owner->email)->send(new PropertyInquiry(
                propertyName: $house->name,
                unitName: $unit?->unit_type,
                senderName: $data['name'],
                senderEmail: $data['email'],
                inquiryMessage: $data['message'],
            ));
        } catch (Throwable $exception) {
            Log::warning('Property inquiry email delivery failed.', [
                'house_id' => $house->getKey(),
                'unit_id' => $unit?->getKey(),
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'inquiry' => 'Your inquiry could not be sent right now. Please try again in a few minutes.',
            ]);
        }
    }
}
