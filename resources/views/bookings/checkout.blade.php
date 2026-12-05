<x-shell title="Checkout #{{ $booking->booking_id }} | MCTBS">
    <x-slot:nav>
        @if ($dashboardPrefix === 'owner')
            @include('partials.owner-nav', ['activePage' => 'bookings'])
        @else
            @include('partials.staff-nav', ['activePage' => 'bookings'])
        @endif
    </x-slot:nav>

    <style>
        .checkout-dialog { position: fixed; inset: 0; margin: auto; width: min(680px, calc(100vw - 28px)); max-height: calc(100vh - 40px); overflow: auto; padding: 0; border: 1px solid var(--border); border-radius: 12px; color: var(--text); }
        .checkout-dialog::backdrop { background: rgba(15, 23, 42, .65); }
        .checkout-dialog-header, .checkout-dialog-body, .checkout-dialog-actions { padding: 16px 20px; }
        .checkout-dialog-header, .checkout-dialog-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .checkout-dialog-header { border-bottom: 1px solid var(--border); }
        .checkout-dialog-actions { justify-content: flex-end; border-top: 1px solid var(--border); }
        .checkout-layout { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr) minmax(0, 1fr); gap: 18px; align-items: start; }
        .checkout-layout > *, .checkout-history > .card { min-width: 0; margin-bottom: 0; }
        .checkout-history { display: grid; gap: 18px; }
        .checkout-payment-history-row, .checkout-refund-history-row { align-items: flex-start; gap: 12px; }
        .damage-card-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
        .damage-card { position: relative; display: block; padding: 14px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .damage-card:has(input:checked) { border-color: var(--primary); box-shadow: 0 0 0 2px color-mix(in srgb, var(--primary) 20%, transparent); }
        .damage-card:focus-within { outline: 2px solid var(--primary); outline-offset: 2px; }
        .damage-card-selection { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .damage-card .form-group { display: grid; gap: 6px; }
        .damage-card input[type="number"]:disabled { opacity: .55; }
        @media (max-width: 900px) {
            .checkout-layout, .checkout-history { grid-template-columns: minmax(0, 1fr); }
            .checkout-breakdown, .checkout-payment, .checkout-history { grid-column: 1; }
        }
    </style>

    <div class="container" style="margin-top:24px;max-width:1440px">
        <div class="page-header-row page-header">
            <div>
                @if ($booking->status === \App\Support\BookingStatus::CHECKED_IN)
                    <a href="{{ route($dashboardPrefix.'.guests.check-in', $booking->booking_id) }}" class="text-muted fs-sm"><i class="fa fa-arrow-left"></i> Back to Guest Check-in</a>
                @else
                    <a href="{{ route($dashboardPrefix.'.bookings.show', $booking->booking_id) }}" class="text-muted fs-sm"><i class="fa fa-arrow-left"></i> Back to Booking Details</a>
                @endif
                <h1 class="mt-1">Checkout · Booking #{{ $booking->booking_id }}</h1>
                <p>{{ $booking->unit->unit_type }} · {{ $booking->unit->house->name }} · {{ $booking->displayGuestName() }}</p>
            </div>
            <span class="badge {{ $isReadOnly ? 'badge-completed' : 'badge-accepted' }}">{{ \App\Support\BookingStatus::canonical($booking->status) }}</span>
        </div>

        @if (session('success'))
            <div class="alert alert-success mb-3" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-3" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($isEarlyCheckout)
            <div class="alert alert-warning mb-3" role="status">
                This stay period is scheduled to end on {{ $activeStay?->check_out->format('M j, Y') }}. If checkout is completed today, it will be recorded as an early checkout.
            </div>
        @endif

        <div class="checkout-layout">
        <section class="card checkout-breakdown">
            <div class="card-header">Checkout Breakdown</div>
            <div class="card-body">
                @php
                    $nights = $booking->stayNights();
                    $extraGuestCharge = $financialSummary['extraGuestCharges'];
                    $roomCharge = $financialSummary['roomCharges'];
                    $payingGuestCount = $booking->activeGuests->where('is_free_child', false)->count();
                    $nightlyRate = (float) ($booking->nightly_rate ?? $booking->unit->price);
                    $roomQuantity = ($booking->pricing_mode ?? 'Per Unit') === 'Per Head'
                        ? $payingGuestCount.' paying guests × '.$nights.' nights'
                        : $nights.' nights';
                    $roomPrice = '₱'.number_format($nightlyRate, 2)
                        .(($booking->pricing_mode ?? 'Per Unit') === 'Per Head' ? ' / guest / night' : ' / unit / night');
                @endphp
                <div class="booking-price-line">
                    <span>Stay/room charge <small class="booking-price-detail">{{ $roomQuantity }} × {{ $roomPrice }}</small></span>
                    <strong class="booking-price-amount">₱{{ number_format($roomCharge, 2) }}</strong>
                </div>
                @if ($extraGuestCharge > 0)
                    <div class="booking-price-line">
                        <span>Extra guest charges <small class="booking-price-detail">{{ $booking->extra_guest_count }} guests × {{ $nights }} nights × ₱{{ number_format((float) $booking->extra_guest_fee, 2) }} / guest / night · included in accommodation</small></span>
                        <strong class="booking-price-amount">₱{{ number_format($extraGuestCharge, 2) }}</strong>
                    </div>
                @endif

                @foreach ($booking->addons as $addon)
                    @if ((float) $addon->price * (int) $addon->quantity > 0)
                        <div class="booking-price-line">
                            <span>Added amenities · {{ $addon->name }} × {{ $addon->quantity }} <small>(included by financial contract)</small></span>
                            <strong class="booking-price-amount booking-price-amount--blue">₱{{ number_format((float) $addon->price * $addon->quantity, 2) }}</strong>
                        </div>
                    @endif
                @endforeach
                @foreach ($booking->additionalCharges as $charge)
                    @if ((float) $charge->total_amount > 0)
                        <div class="booking-price-line" data-checkout-charge="{{ $charge->additional_charge_id }}">
                            <span>Previously recorded checkout charge · {{ $charge->description }} × {{ $charge->quantity }}</span>
                            <strong class="booking-price-amount booking-price-amount--red">₱{{ number_format((float) $charge->total_amount, 2) }}</strong>
                        </div>
                    @endif
                @endforeach
                @foreach ($booking->damageReports as $damageReport)
                    <div class="card mb-2" data-damage-assessment="{{ $damageReport->damage_id }}">
                        <div class="card-body">
                            <div class="flex-between">
                                <strong>{{ $damageReport->item_name ?: $damageReport->description }}</strong>
                                <span class="badge badge-pending">{{ $damageReport->displaySettlementStatus($netBalance) }}</span>
                            </div>
                            <p class="mb-1">{{ $damageReport->description }}@if ($damageReport->severity) · {{ $damageReport->severity }}@endif</p>
                            @if ($damageReport->condition_before)
                                <p class="mb-1"><strong>Condition before:</strong> {{ $damageReport->condition_before }}</p>
                            @endif
                            @if ($damageReport->condition_after)
                                <p class="mb-1"><strong>Condition after:</strong> {{ $damageReport->condition_after }}</p>
                            @endif
                            @if ($damageReport->proposed_amount === null)
                                <p class="mb-1">Historical damage record only. No evidence-based proposal or charge is recorded. Submit a new assessment if appropriate.</p>
                            @else
                                <p class="mb-1">{{ $damageReport->assessment_explanation }}</p>
                                <p class="mb-1">Proposed assessment: ₱{{ number_format((float) $damageReport->proposed_amount, 2) }}</p>
                            @endif
                            @if ($damageReport->settlement_status === \App\Models\DamageReport::SETTLEMENT_AGREED)
                                <p class="mb-1"><strong>Final agreed amount: ₱{{ number_format((float) $damageReport->agreed_amount, 2) }}</strong></p>
                                <p class="mb-1"><strong>Payment status:</strong> {{ $damageReport->paymentStatusLabel($netBalance) }}. Payment is tracked through the overall booking balance.</p>
                            @elseif ($damageReport->settlement_status === \App\Models\DamageReport::SETTLEMENT_WAIVED)
                                <p class="mb-1"><strong>Charge waived</strong></p>
                            @endif
                            @if ($damageReport->resolution_notes)
                                <p class="mb-1"><strong>Settlement notes:</strong> {{ $damageReport->resolution_notes }}</p>
                            @endif
                            @foreach ($damageReport->evidence as $evidence)
                                <a class="btn btn-outline btn-sm mt-1" href="{{ route('damage-evidence.show', $evidence->evidence_id) }}">
                                    View evidence: {{ $evidence->original_name }}
                                </a>
                            @endforeach
                            @if (! $isReadOnly && $damageReport->proposed_amount !== null && ! in_array($damageReport->settlement_status, [
                                \App\Models\DamageReport::SETTLEMENT_AGREED,
                                \App\Models\DamageReport::SETTLEMENT_WAIVED,
                            ], true))
                                <form method="POST" action="{{ route($dashboardPrefix.'.bookings.damage-reports.settlement', [$booking->booking_id, $damageReport->damage_id]) }}" class="mt-2">
                                    @csrf
                                    <div class="booking-fields-grid">
                                        <div class="form-group">
                                            <label for="damage-settlement-status-{{ $damageReport->damage_id }}">Final settlement</label>
                                            <select id="damage-settlement-status-{{ $damageReport->damage_id }}" name="settlement_status" required>
                                                <option value="{{ \App\Models\DamageReport::SETTLEMENT_AGREED }}">Agreed amount</option>
                                                <option value="{{ \App\Models\DamageReport::SETTLEMENT_WAIVED }}">Waive charge</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="damage-agreed-amount-{{ $damageReport->damage_id }}">Agreed amount (can be partial)</label>
                                            <input id="damage-agreed-amount-{{ $damageReport->damage_id }}" type="number" name="agreed_amount" min="0.01" max="{{ $damageReport->proposed_amount }}" step="0.01" value="{{ $damageReport->proposed_amount }}" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="damage-resolution-{{ $damageReport->damage_id }}">Agreement or waiver explanation</label>
                                        <textarea id="damage-resolution-{{ $damageReport->damage_id }}" name="resolution_notes" rows="2" maxlength="2000" required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Record final settlement</button>
                                </form>
                            @endif
                            @if ($damageReport->events->isNotEmpty())
                                <details class="mt-2">
                                    <summary>Assessment history</summary>
                                    @foreach ($damageReport->events as $event)
                                        <p class="form-hint mb-1">
                                            {{ $event->created_at?->format('M j, Y g:i A') }} ·
                                            {{ $event->actor?->first_name ?? 'Former user' }} ·
                                            {{ $event->event_type }}{{ $event->notes ? ': '.$event->notes : '' }}
                                        </p>
                                    @endforeach
                                </details>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if ($approvedDiscountTotal > 0)
                    <div class="booking-price-line">
                        <span>Eligible verified Senior/PWD discounts</span>
                        <strong class="booking-price-amount booking-price-amount--green">−₱{{ number_format((float) $approvedDiscountTotal, 2) }}</strong>
                    </div>
                @endif
                <div class="booking-price-line booking-price-line--total">
                    <span>Accommodation after discounts</span>
                    <strong class="booking-price-amount">₱{{ number_format($financialSummary['accommodationAfterDiscounts'], 2) }}</strong>
                </div>
                <div class="booking-price-line">
                    <span>Amenities and add-ons included by financial contract</span>
                    <strong class="booking-price-amount booking-price-amount--blue">₱{{ number_format($financialSummary['amenities'], 2) }}</strong>
                </div>
                <div class="booking-price-line">
                    <span>Previously recorded checkout charges</span>
                    <strong class="booking-price-amount booking-price-amount--red">₱{{ number_format($financialSummary['additionalCharges'], 2) }}</strong>
                </div>
                <div class="booking-price-line">
                    <span>Agreed damage settlements</span>
                    <strong class="booking-price-amount booking-price-amount--red">₱{{ number_format($financialSummary['approvedDamageCharges'], 2) }}</strong>
                </div>
                @if ($booking->discounts->isNotEmpty())
                    <div class="policy-box mt-2">
                        <strong>Discount status</strong>
                        @foreach ($booking->discounts as $discount)
                            @php
                                $discountHasCheckoutError = (int) old('dashboard_discount_id', 0) === $discount->discount_id;
                                $canReviewDiscount = ! $isReadOnly
                                    && $discount->verification_status === \App\Support\BookingStatus::PENDING
                                    && $discount->guest->roster_status === \App\Models\BookingGuest::ROSTER_ACTIVE;
                            @endphp
                            <div class="mt-2">
                                <div class="flex-between fs-sm">
                                    <span>
                                        {{ $discount->guest->full_name }} · {{ $discount->discount_type }} discount · {{ $discount->verification_status }}
                                        @if ($discount->guest->roster_status !== \App\Models\BookingGuest::ROSTER_ACTIVE)
                                            (removed guest; excluded)
                                        @elseif ($discount->verification_status !== 'Verified')
                                            (not applied)
                                        @else
                                            (applied once)
                                        @endif
                                    </span>
                                    @if ($discount->verification_status === 'Verified' && $discount->guest->roster_status === \App\Models\BookingGuest::ROSTER_ACTIVE)
                                        <strong>−₱{{ number_format($discount->discount_amount, 2) }}</strong>
                                    @endif
                                </div>
                                @if ($canReviewDiscount)
                                    @if ($discountHasCheckoutError && $errors->has('discount'))
                                        <p class="form-hint text-danger" role="alert">{{ $errors->first('discount') }}</p>
                                    @endif
                                    <div class="arrival-review-discount-actions mt-2">
                                        <form method="POST" action="{{ route($dashboardPrefix.'.discounts.review', $discount->discount_id) }}">
                                            @csrf
                                            <input type="hidden" name="return_to_checkout" value="1">
                                            <input type="hidden" name="dashboard_discount_id" value="{{ $discount->discount_id }}">
                                            <button type="submit" name="status" value="Verified" class="btn btn-success btn-sm">Verify ID</button>
                                        </form>
                                        <details class="arrival-review-reject" @if ($discountHasCheckoutError && $errors->has('verification_note')) open @endif>
                                            <summary class="btn btn-outline btn-sm">Reject ID</summary>
                                            <form method="POST" action="{{ route($dashboardPrefix.'.discounts.review', $discount->discount_id) }}" class="arrival-review-reject-form">
                                                @csrf
                                                <input type="hidden" name="return_to_checkout" value="1">
                                                <input type="hidden" name="dashboard_discount_id" value="{{ $discount->discount_id }}">
                                                <label class="required" for="checkout-discount-note-{{ $discount->discount_id }}">Why can’t this ID be accepted?</label>
                                                <textarea id="checkout-discount-note-{{ $discount->discount_id }}" name="verification_note" rows="2" maxlength="500" required>{{ $discountHasCheckoutError ? old('verification_note') : '' }}</textarea>
                                                @if ($discountHasCheckoutError && $errors->has('verification_note'))
                                                    <p class="form-hint text-danger" role="alert">{{ $errors->first('verification_note') }}</p>
                                                @endif
                                                <div class="arrival-review-reject-actions">
                                                    <button type="button" class="btn btn-outline btn-sm" data-close-arrival-reject>Cancel</button>
                                                    <button type="submit" name="status" value="Invalid" class="btn btn-danger btn-sm">Confirm rejection</button>
                                                </div>
                                            </form>
                                        </details>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="booking-price-line booking-price-line--total">
                    <span>Final amount due</span>
                    <strong class="booking-price-amount">₱{{ number_format($financialSummary['finalAmountDue'], 2) }}</strong>
                </div>
                @if ($refundedTotal > 0)
                    <div class="booking-price-line">
                        <span>Refunds</span>
                        <strong class="booking-price-amount booking-price-amount--orange">−₱{{ number_format((float) $refundedTotal, 2) }}</strong>
                    </div>
                @endif
                <div class="booking-price-line">
                    <span>Payments made</span>
                    <strong class="booking-price-amount booking-price-amount--green">−₱{{ number_format((float) $verifiedPaymentTotal, 2) }}</strong>
                </div>
                <hr class="divider">
                <div class="booking-price-line booking-price-line--total">
                    <span>
                        @if ($netBalance < 0)
                            Refunded
                        @else
                            Outstanding balance <small>(Balance to pay)</small>
                        @endif
                    </span>
                    <strong class="booking-price-amount booking-price-amount--{{ $netBalance < 0 ? 'orange' : ($netBalance === 0.0 ? 'green' : 'red') }}">
                        @if ($netBalance < 0)
                            −₱{{ number_format(abs($netBalance), 2) }}
                        @else
                            ₱{{ number_format($netBalance, 2) }}
                        @endif
                    </strong>
                </div>
                @if ($financialSummary['refundableOverpayment'] > 0)
                    <div class="booking-price-line booking-price-line--total">
                        <span>Refundable overpayment</span>
                        <strong class="booking-price-amount booking-price-amount--orange">₱{{ number_format($financialSummary['refundableOverpayment'], 2) }}</strong>
                    </div>
                @endif

                @unless ($isReadOnly)
                    @if ($isEarlyCheckout)
                        <div class="form-group mt-3">
                            <label class="required" for="early-checkout-reason">Reason for early checkout</label>
                            <textarea id="early-checkout-reason" name="early_checkout_reason" form="checkout-complete-form" rows="3" maxlength="1000" required>{{ old('early_checkout_reason') }}</textarea>
                            @error('early_checkout_reason')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if ($isEarlyCheckout)
                        <p class="form-hint mt-2 mb-0">Complete every field marked Required. Checkout cannot continue while a required field is missing.</p>
                    @endif
                    <div class="flex-center gap-1 mt-3" style="flex-wrap:wrap;justify-content:flex-start">
                        <button type="button" class="btn btn-outline" data-open-checkout-dialog>Damage/Missing Items</button>
                        <form id="checkout-complete-form" method="POST" action="{{ route($dashboardPrefix.'.bookings.checkout.complete', $booking->booking_id) }}" data-checkout-validation-form onsubmit="return confirm('Complete checkout for this booking?')">
                            @csrf
                            <div class="alert alert-danger checkout-validation-message mb-2" role="alert" data-checkout-validation-message hidden></div>
                            <button type="submit" class="btn btn-primary" @disabled($balanceDue > 0 || $hasUnderReviewPayment)>
                                Complete Checkout
                            </button>
                        </form>
                    </div>
                    @if ($hasUnderReviewPayment)
                        <p class="alert alert-warning mt-3 mb-0">A submitted payment still needs review before checkout can be completed.</p>
                    @elseif ($balanceDue > 0)
                        <p class="form-hint mt-2 mb-0">Pay the remaining balance before completing checkout.</p>
                    @endif
                @else
                    <p class="text-muted mt-3 mb-0">Checkout is complete. This page is read-only.</p>
                @endunless
            </div>
        </section>

        <div class="checkout-history">
            <section class="card">
                <div class="card-header">Payment History</div>
                <div class="card-body">
                    @forelse ($booking->payments->sortByDesc('payment_date') as $payment)
                        <div class="flex-between checkout-payment-history-row mb-2">
                            <div>
                                <strong>{{ $payment->payment_method }} · ₱{{ number_format((float) $payment->amount, 2) }}</strong>
                                <div class="text-muted fs-sm">{{ $payment->payment_date->format('M j, Y g:i A') }} · {{ $payment->payment_status }}</div>
                                @if ($payment->reference_number)
                                    <div class="text-muted fs-sm">Reference: {{ $payment->reference_number }}</div>
                                @endif
                            </div>
                            @if ($payment->payment_receipt)
                                <a href="{{ route('payments.proof', $payment->payment_id) }}" class="btn btn-outline btn-sm">View receipt</a>
                            @endif
                        </div>
                        @if (! $loop->last)<hr class="divider">@endif
                    @empty
                        <p class="text-muted mb-0">No payments recorded.</p>
                    @endforelse
                </div>
            </section>

            <section class="card">
                <div class="card-header">Refund History</div>
                <div class="card-body">
                    @forelse ($booking->refunds->sortByDesc('created_at') as $refund)
                        <div class="flex-between checkout-refund-history-row">
                            <div>
                                <strong>₱{{ number_format((float) $refund->amount, 2) }} · {{ $refund->reason }}</strong>
                                <div class="text-muted fs-sm">
                                    {{ $refund->processed_at?->format('M j, Y g:i A') ?? $refund->created_at?->format('M j, Y g:i A') }}
                                    @if ($refund->processedBy)
                                        · {{ $refund->processedBy->first_name }} {{ $refund->processedBy->last_name }}
                                    @endif
                                    @if ($refund->refund_reference)
                                        · Reference: {{ $refund->refund_reference }}
                                    @endif
                                    · Payment #{{ $refund->payment_id }}
                                </div>
                            </div>
                            <span class="badge {{ $refund->refund_status === 'Refunded' ? 'badge-verified' : 'badge-pending' }}">{{ $refund->refund_status }}</span>
                        </div>
                        @if (! $loop->last)<hr class="divider">@endif
                    @empty
                        <p class="text-muted mb-0">No refunds have been recorded.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="card checkout-payment">
            <div class="card-header">Record Payment</div>
            <div class="card-body">
                @if ($isReadOnly)
                    <p class="text-muted mb-0">Checkout is complete. Payment records are read-only.</p>
                @elseif ($balanceDue > 0)
                    <p class="form-hint">Record a payment collected by the {{ $dashboardPrefix }}. It will be marked as verified. Complete all fields marked Required before recording payment.</p>
                    <form method="POST" action="{{ route($dashboardPrefix.'.bookings.checkout.payments', $booking->booking_id) }}" enctype="multipart/form-data" data-checkout-validation-form>
                        @csrf
                        <div class="alert alert-danger checkout-validation-message mb-2" role="alert" data-checkout-validation-message hidden></div>
                        <div class="form-group">
                            <label class="required" for="checkout-method">Payment method</label>
                            <select id="checkout-method" name="payment_method" required>
                                <option value="">Select a method</option>
                                <option>Cash</option>
                                <option>GCash</option>
                                <option>Bank Transfer</option>
                            </select>
                            @error('payment_method')<p class="form-hint text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group">
                            <label class="required" for="checkout-amount">Amount (₱)</label>
                            <input id="checkout-amount" name="amount" type="number" min="0.01" max="{{ number_format($balanceDue, 2, '.', '') }}" step="0.01" value="{{ number_format($balanceDue, 2, '.', '') }}" required>
                            @error('amount')<p class="form-hint text-danger" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group">
                            <label for="checkout-reference">Reference number</label>
                            <input id="checkout-reference" name="reference_number" type="text" maxlength="100" placeholder="Optional for in-person payments">
                        </div>
                        <div class="form-group">
                            <label for="checkout-proof">Receipt image or PDF</label>
                            <input id="checkout-proof" name="payment_receipt" type="file" accept="image/jpeg,image/png,application/pdf">
                        </div>
                        <div class="form-group">
                            <label for="checkout-notes">Notes</label>
                            <textarea id="checkout-notes" name="notes" rows="2" maxlength="1000"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Record Payment</button>
                    </form>
                @else
                    <p class="text-success mb-0">The balance is fully paid.</p>
                @endif
            </div>
        </section>
        </div>
    </div>

    @unless ($isReadOnly)
        <dialog class="checkout-dialog" id="damage-items-dialog" aria-labelledby="damage-items-dialog-title">
            <div class="checkout-dialog-header">
                <strong id="damage-items-dialog-title">Damage/Missing Items</strong>
            </div>
            <form method="POST" enctype="multipart/form-data" action="{{ route($dashboardPrefix.'.bookings.checkout.damages.store', $booking->booking_id) }}">
                @csrf
                <div class="checkout-dialog-body">
                    <p class="text-muted fs-sm">Record one evidence-based assessment per affected item. Catalog prices are not used to calculate the proposed amount. No amount is added to the booking balance until a final settlement is agreed.</p>
                    @if ($booking->unit->damageItems->isNotEmpty())
                        <div class="form-group">
                            <label for="damage-unit-item">Catalog item (optional)</label>
                            <select id="damage-unit-item" name="unit_damage_item_id">
                                <option value="">Other item</option>
                                @foreach ($booking->unit->damageItems as $damageItem)
                                    <option value="{{ $damageItem->unit_damage_item_id }}" @selected((string) old('unit_damage_item_id') === (string) $damageItem->unit_damage_item_id)>
                                        {{ $damageItem->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <p class="form-hint">No affected-item catalog entries are configured for this unit. You can still identify an item below.</p>
                    @endif
                    <div class="form-group">
                        <label class="required" for="damage-item-name">Affected item</label>
                        <input id="damage-item-name" name="item_name" value="{{ old('item_name') }}" maxlength="191" required>
                    </div>
                    <div class="form-group">
                        <label class="required" for="damage-description">Observed damage or missing condition</label>
                        <textarea id="damage-description" name="description" rows="3" maxlength="1000" required>{{ old('description') }}</textarea>
                    </div>
                    <div class="booking-fields-grid">
                        <div class="form-group">
                            <label for="damage-condition-before">Condition before (if known)</label>
                            <textarea id="damage-condition-before" name="condition_before" rows="2" maxlength="1000">{{ old('condition_before') }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="damage-condition-after">Condition after (observed)</label>
                            <textarea id="damage-condition-after" name="condition_after" rows="2" maxlength="1000">{{ old('condition_after') }}</textarea>
                        </div>
                    </div>
                    <div class="booking-fields-grid">
                        <div class="form-group">
                            <label class="required" for="damage-severity">Severity</label>
                            <select id="damage-severity" name="severity" required>
                                @foreach (['Minor', 'Moderate', 'Severe', 'Missing'] as $severity)
                                    <option value="{{ $severity }}" @selected(old('severity') === $severity)>{{ $severity }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="required" for="damage-proposed-amount">Proposed compensation (₱)</label>
                            <input id="damage-proposed-amount" type="number" name="proposed_amount" min="0.01" max="999999" step="0.01" value="{{ old('proposed_amount') }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="required" for="damage-assessment-explanation">Assessment explanation</label>
                        <textarea id="damage-assessment-explanation" name="assessment_explanation" rows="3" maxlength="2000" required>{{ old('assessment_explanation') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="required" for="damage-evidence">Evidence (photos or PDF, up to 5 files)</label>
                        <input id="damage-evidence" type="file" name="evidence[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required>
                    </div>
                    @foreach ($errors->all() as $error)
                        <p class="form-hint text-danger mt-2">{{ $error }}</p>
                    @endforeach
                </div>
                <div class="checkout-dialog-actions">
                    <button type="button" class="btn btn-outline" data-close-checkout-dialog>Cancel</button>
                    <button type="submit" class="btn btn-primary">Propose assessment</button>
                </div>
            </form>
        </dialog>
    @endunless

    <script>
        (() => {
            document.addEventListener('click', (event) => {
                if (event.target.closest('[data-open-checkout-dialog]')) {
                    document.getElementById('damage-items-dialog')?.showModal();
                }

                if (event.target.closest('[data-close-checkout-dialog]')) {
                    event.target.closest('dialog')?.close();
                }
            });

            const updateCheckoutValidationMessage = (form) => {
                const message = form.querySelector('[data-checkout-validation-message]');
                if (!message) {
                    return;
                }

                const invalidRequiredFields = Array.from(form.elements).filter((field) => field.required && !field.validity.valid);
                if (invalidRequiredFields.length === 0) {
                    message.hidden = true;
                    message.textContent = '';
                    return;
                }

                const labels = [...new Set(invalidRequiredFields.map((field) => {
                    const label = Array.from(field.labels || [])
                        .map((item) => item.textContent.trim())
                        .find((text) => text !== '');

                    return label || field.name || 'required field';
                }))];

                message.textContent = `Checkout cannot continue until you complete: ${labels.join(', ')}.`;
                message.hidden = false;
            };

            document.addEventListener('invalid', (event) => {
                const form = event.target.form;
                if (form?.matches('[data-checkout-validation-form]')) {
                    updateCheckoutValidationMessage(form);
                }
            }, true);

            ['input', 'change'].forEach((eventName) => {
                document.addEventListener(eventName, (event) => {
                    const form = event.target.form;
                    if (form?.matches('[data-checkout-validation-form]')) {
                        updateCheckoutValidationMessage(form);
                    }
                }, true);
            });

            @if ($errors->hasAny(['item_name', 'unit_damage_item_id', 'description', 'condition_before', 'condition_after', 'severity', 'proposed_amount', 'assessment_explanation', 'evidence']) || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'evidence.')))
                document.getElementById('damage-items-dialog')?.showModal();
            @endif
        })();
    </script>
</x-shell>
