<x-shell title="Downpayment · Booking #{{ $booking->booking_id }} | MCTBS">
    <x-slot:nav>@include('partials.nav', ['activePage' => 'bookings'])</x-slot:nav>

    <style>
        .downpayment-layout {
            display: grid;
            grid-template-columns: minmax(210px, .85fr) minmax(320px, 1.35fr) minmax(250px, 1fr);
            gap: 20px;
            align-items: start;
        }
        .downpayment-method-input {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            clip-path: inset(50%);
        }
        .downpayment-method-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 16px;
        }
        .downpayment-method-tab {
            display: flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: var(--card);
            cursor: pointer;
            font: inherit;
            font-weight: 600;
            text-align: center;
        }
        .downpayment-method-paymongo {
            border-style: dashed;
            color: var(--text-muted);
        }
        .downpayment-method-input:checked + .downpayment-method-tab {
            border-color: var(--accent);
            color: var(--accent);
            box-shadow: 0 0 0 1px var(--accent);
        }
        .downpayment-method-input:focus-visible + .downpayment-method-tab {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .downpayment-method-instructions {
            display: none;
            grid-column: 1 / -1;
            margin: 0;
            padding: 16px;
            border-color: var(--border);
            background: var(--surface, var(--card));
            color: var(--text);
        }
        .downpayment-method-instructions-default { display: block; }
        #downpayment-gcash:checked ~ .downpayment-method-instructions-gcash,
        #downpayment-bank:checked ~ .downpayment-method-instructions-bank { display: block; }
        #downpayment-gcash:checked ~ .downpayment-method-instructions-default,
        #downpayment-bank:checked ~ .downpayment-method-instructions-default { display: none; }
        .downpayment-qr-placeholder {
            display: grid;
            width: 132px;
            min-height: 132px;
            align-content: center;
            justify-items: center;
            gap: 8px;
            padding: 12px;
            border: 1px dashed var(--border);
            border-radius: 10px;
            background: var(--card);
            color: var(--text-muted);
            font-size: 11px;
            text-align: center;
        }
        .downpayment-qr-placeholder i { color: var(--accent); font-size: 36px; }
        .downpayment-instruction-content { min-width: 0; }
        .downpayment-gcash-details {
            display: grid;
            justify-items: center;
            gap: 7px;
            text-align: center;
        }
        .downpayment-gcash-label { color: var(--text-muted); font-size: 11px; }
        .downpayment-payment-detail {
            display: block;
            color: var(--heading-color);
            font-size: 18px;
            letter-spacing: .02em;
        }
        .downpayment-steps {
            display: grid;
            gap: 5px;
            width: 100%;
            margin: 8px 0 0;
            padding-left: 18px;
            color: var(--text-muted);
            font-size: 12px;
            line-height: 1.45;
            text-align: left;
        }
        .downpayment-steps strong { color: var(--heading-color); font-size: 10px; letter-spacing: .03em; }
        .downpayment-bank-detail {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 4px 12px;
            padding: 6px 0;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
        }
        .downpayment-bank-detail span { color: var(--text-muted); }
        .downpayment-bank-detail strong { color: var(--heading-color); }
        .downpayment-breakdown-total {
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }
        .downpayment-form {
            display: contents;
        }
        .downpayment-file-input { font-size: 12px; }
        .downpayment-file-input::file-selector-button {
            margin-right: 10px;
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: var(--surface, var(--card));
            color: var(--text);
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }
        .downpayment-proof-preview {
            display: block;
            max-width: 180px;
            max-height: 180px;
            margin-top: 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            object-fit: contain;
        }
        .downpayment-pending-column { grid-column: 1 / 3; }
        @media (max-width: 900px) {
            .downpayment-layout { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .downpayment-breakdown-column { grid-column: 1 / -1; }
        }
        @media (max-width: 640px) {
            .downpayment-layout { grid-template-columns: minmax(0, 1fr); }
            .downpayment-breakdown-column { grid-column: auto; }
            .downpayment-qr-placeholder { width: 112px; min-height: 112px; }
        }
    </style>

    <div class="container" style="margin-top:24px">
        <div class="page-header">
            <a href="{{ route('guest.bookings.show', $booking->booking_id) }}" class="text-muted fs-sm">
                <i class="fa fa-arrow-left"></i> Back to booking
            </a>
            <h1 class="mt-1">Downpayment · Booking #{{ $booking->booking_id }}</h1>
            <p>{{ $booking->unit->unit_type }} · {{ $booking->unit->house->name }}</p>
        </div>

        @php
            $nights = $booking->stayNights();
            $approvedDiscountTotal = \App\Support\BookingFinancialContract::approvedDiscounts($booking);
            $currentCharges = $booking->amountDueAtCheckout();
            $verifiedPaymentTotal = \App\Support\BookingFinancialContract::verifiedPayments($booking);
            $estimatedCheckoutBalance = max(0, $remainingBalance - $downpaymentAmount);
            $activeGuests = $booking->activeGuests;
            $payingGuestCount = $activeGuests->isNotEmpty()
                ? $activeGuests->where('is_free_child', false)->count()
                : null;
            $nightlyRate = (float) ($booking->nightly_rate ?? $booking->unit->price);
            $roomQuantity = $booking->usesPerHeadPricing()
                ? ($payingGuestCount === null ? 'Paying guests as booked' : $payingGuestCount.' paying guests').' × '.$nights.' nights'
                : $nights.' nights';
            $roomPrice = '₱'.number_format($nightlyRate, 2)
                .($booking->usesPerHeadPricing() ? ' / guest / night' : ' / unit / night');
        @endphp

        <div class="downpayment-layout">
            @if ($hasUnderReviewPayment)
                <div class="downpayment-pending-column">
                    <section class="card">
                        <div class="card-header">Submit payment details</div>
                        <div class="card-body">
                            <div class="alert alert-info mb-0">Your downpayment is being reviewed.</div>
                        </div>
                    </section>
                </div>
            @else
                <form id="downpayment-form" class="downpayment-form" method="POST" action="{{ route('guest.bookings.payments.store', $booking->booking_id) }}" enctype="multipart/form-data">
                    @csrf
                    <section class="card">
                        <div class="card-header">Choose payment method</div>
                        <div class="card-body">
                            <p class="form-hint">Select how you paid.</p>
                            <div class="downpayment-method-tabs">
                                <input class="downpayment-method-input" id="downpayment-gcash" type="radio" name="payment_method" value="GCash" @checked(old('payment_method', 'GCash') === 'GCash') required>
                                <label class="downpayment-method-tab" for="downpayment-gcash">
                                    <i class="fa fa-mobile-alt" aria-hidden="true"></i> GCash
                                </label>
                                <input class="downpayment-method-input" id="downpayment-bank" type="radio" name="payment_method" value="Bank Transfer" @checked(old('payment_method') === 'Bank Transfer')>
                                <label class="downpayment-method-tab" for="downpayment-bank">
                                    <i class="fa fa-university" aria-hidden="true"></i> Bank Transfer
                                </label>
                                <button type="button" class="downpayment-method-tab downpayment-method-paymongo" title="PayMongo integration coming soon">
                                    PayMongo (Coming soon)
                                </button>
                                <div class="policy-box downpayment-method-instructions downpayment-method-instructions-gcash">
                                    <div class="downpayment-gcash-details">
                                        <div class="downpayment-qr-placeholder" aria-label="QR code image placeholder">
                                            <i class="fa fa-qrcode" aria-hidden="true"></i>
                                            <span>QR code placeholder</span>
                                        </div>
                                        <span class="downpayment-gcash-label">GCash number</span>
                                        <strong class="downpayment-payment-detail">0976 123 4567</strong>
                                        <ol class="downpayment-steps">
                                            <li><strong>STEP 1:</strong> Open the GCash app.</li>
                                            <li><strong>STEP 2:</strong> Scan the QR placeholder or send to the number above.</li>
                                            <li><strong>STEP 3:</strong> Pay the downpayment due or the full remaining balance.</li>
                                            <li><strong>STEP 4:</strong> Attach your payment receipt below.</li>
                                        </ol>
                                    </div>
                                </div>
                                <div class="policy-box downpayment-method-instructions downpayment-method-instructions-bank">
                                    <div class="downpayment-instruction-content">
                                        <div class="downpayment-bank-detail">
                                            <span>Account name</span>
                                            <strong>MCTBS Sample Account</strong>
                                        </div>
                                        <div class="downpayment-bank-detail">
                                            <span>Account number</span>
                                            <strong>0000 1234 5678</strong>
                                        </div>
                                        <ol class="downpayment-steps">
                                            <li><strong>STEP 1:</strong> Open your bank app or visit your bank.</li>
                                            <li><strong>STEP 2:</strong> Transfer to the account shown above.</li>
                                            <li><strong>STEP 3:</strong> Pay the downpayment due or the full remaining balance.</li>
                                            <li><strong>STEP 4:</strong> Attach your transfer receipt below.</li>
                                        </ol>
                                    </div>
                                </div>
                                <div class="policy-box downpayment-method-instructions downpayment-method-instructions-default">
                                    Choose a payment method to see its instructions.
                                </div>
                            </div>
                            @error('payment_method')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                        </div>
                    </section>

                    <section class="card">
                        <div class="card-header">Submit payment details</div>
                        <div class="card-body">
                            <div class="flex-between fw-bold fs-lg mb-2">
                                <span>Downpayment due</span>
                                <strong>₱{{ number_format($downpaymentAmount, 2) }}</strong>
                            </div>
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <div class="form-group">
                                <label for="downpayment-amount">Amount (₱)</label>
                                <input id="downpayment-amount" name="amount" type="number" inputmode="decimal" value="{{ old('amount', number_format($downpaymentAmount, 2, '.', '')) }}" min="{{ number_format($downpaymentAmount, 2, '.', '') }}" max="{{ number_format($remainingBalance, 2, '.', '') }}" step="0.01" required>
                                <small class="form-hint">Minimum downpayment: ₱{{ number_format($downpaymentAmount, 2) }}.</small>
                                @error('amount')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label for="downpayment-reference">Reference number</label>
                                <input id="downpayment-reference" name="reference_number" type="text" value="{{ old('reference_number') }}" maxlength="100">
                                @error('reference_number')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label for="downpayment-proof">Payment proof (JPG, PNG, or PDF)</label>
                                <input id="downpayment-proof" class="downpayment-file-input" name="payment_receipt" type="file" accept="image/jpeg,image/png,application/pdf" required>
                                <small class="form-hint">Up to 5 MB.</small>
                                @error('payment_receipt')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-group">
                                <label for="downpayment-notes">Notes</label>
                                <textarea id="downpayment-notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                                @error('notes')<p class="form-hint text-danger">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Submit Downpayment</button>
                        </div>
                    </section>
                </form>
            @endif

            <div class="downpayment-breakdown-column">
                <section class="card">
                    <div class="card-header">Bill breakdown</div>
                    <div class="card-body">
                        <div class="booking-price-line">
                            <span>Stay/room charge <small class="booking-price-detail">{{ $roomQuantity }} × {{ $roomPrice }}</small></span>
                            <strong class="booking-price-amount">₱{{ number_format(\App\Support\BookingFinancialContract::roomAmountBeforeDiscounts($booking), 2) }}</strong>
                        </div>
                        @if ((int) $booking->extra_guest_count > 0)
                            <div class="booking-price-line">
                                <span>Extra heads <small class="booking-price-detail">{{ $booking->extra_guest_count }} guests × {{ $nights }} nights × ₱{{ number_format((float) $booking->extra_guest_fee, 2) }} / guest / night</small></span>
                                <strong class="booking-price-amount">₱{{ number_format((float) $booking->extra_guest_total, 2) }}</strong>
                            </div>
                        @endif
                        @if ($approvedDiscountTotal > 0)
                            <div class="booking-price-line">
                                <span>Approved Senior/PWD discounts</span>
                                <strong class="booking-price-amount booking-price-amount--green">−₱{{ number_format($approvedDiscountTotal, 2) }}</strong>
                            </div>
                        @endif
                        <div class="booking-price-line booking-price-line--total">
                            <span>Booking amount</span>
                            <strong class="booking-price-amount">₱{{ number_format($booking->amountDueBeforeCheckout(), 2) }}</strong>
                        </div>
                        <div class="booking-price-line booking-price-line--total">
                            <span>Current amount due</span>
                            <strong class="booking-price-amount{{ $currentCharges > 0 ? ' booking-price-amount--red' : '' }}">₱{{ number_format((float) $currentCharges, 2) }}</strong>
                        </div>
                        @if ($verifiedPaymentTotal > 0)
                            <div class="booking-price-line">
                                <span>Payments made</span>
                                <strong class="booking-price-amount booking-price-amount--green">−₱{{ number_format($verifiedPaymentTotal, 2) }}</strong>
                            </div>
                        @endif
                        <div class="booking-price-line booking-price-line--total">
                            <span>Downpayment due now</span>
                            <strong class="booking-price-amount">₱{{ number_format((float) $downpaymentAmount, 2) }}</strong>
                        </div>
                        <div class="booking-price-line booking-price-line--total">
                            <span>Estimated balance after downpayment</span>
                            <strong class="booking-price-amount booking-price-amount--{{ $estimatedCheckoutBalance > 0 ? 'red' : 'green' }}">₱{{ number_format((float) $estimatedCheckoutBalance, 2) }}</strong>
                        </div>
                        <p class="form-hint mt-2 mb-0">Paying more now lowers your checkout balance.</p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-shell>
