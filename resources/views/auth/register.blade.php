@extends('layouts.auth')

@section('title', 'Register | MCTBS')

@section('content')
<div class="auth-wrapper">
    <div class="auth-left auth-left--register">
        <div class="auth-left-noise"></div>
        <div class="deco-ring deco-ring-1"></div>
        <div class="deco-ring deco-ring-2"></div>
        <div class="deco-ring deco-ring-3"></div>

        <div class="left-content">
            <div class="brand-logo">
                <img src="{{ asset('img/mctbs.png') }}" alt="MCTBS logo">
            </div>

            <h1 class="left-heading">Motal and Contero's<br>Transient Booking System</h1>
            <span class="heading-accent"></span>
            <p class="left-subheader" data-typewriter aria-label="A modern booking system designed for Baguio transient house services.">A modern booking system designed for Baguio transient house services.</p>
        </div>
    </div>

    <div class="auth-right auth-right--register">
        <div class="auth-card auth-card--register">
            <a class="auth-back-link" href="{{ route('home') }}" data-auth-back>
                <i class="fa fa-arrow-left" aria-hidden="true"></i> Go back
            </a>

            @if ($invite)
                <div class="card-eyebrow">
                    <span class="card-eyebrow-dot"></span>
                    You're invited as {{ $invite->role->displayName() }}
                </div>
            @endif

            @if ($token && ! $invite)
                <div class="auth-alert error">
                    <i class="fa fa-clock"></i>
                    <span>This invitation link is invalid or has expired.</span>
                </div>
            @endif

            <h2 class="card-title">
                {{ $invite ? 'Complete your account setup' : 'Create your account' }}
            </h2>
            <p class="card-subtitle">Create your account in two quick steps.</p>

            @php($registrationStartsAtPassword = ! ($errors->has('first_name') || $errors->has('last_name') || $errors->has('email') || $errors->has('phone') || $errors->has('terms_accepted')) && ($errors->has('password') || $errors->has('password_confirmation')))

            <form method="POST" action="{{ route('register') }}" autocomplete="on" class="auth-register-form" data-register-form data-register-initial-step="{{ $registrationStartsAtPassword ? 2 : 1 }}">
                @csrf
                @if ($token)
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif

                <div class="register-progress" data-register-progress aria-label="Registration progress">
                    <div class="register-progress-track" role="progressbar" aria-label="Registration steps" aria-valuemin="0" aria-valuemax="2" aria-valuenow="{{ $registrationStartsAtPassword ? 2 : 1 }}">
                        <span data-register-progress-bar style="width: {{ $registrationStartsAtPassword ? '100%' : '50%' }}"></span>
                    </div>
                    <ol class="register-progress-steps">
                        <li data-register-progress-step="1" @if (! $registrationStartsAtPassword) aria-current="step" @endif>
                            <span class="register-progress-number">1</span>
                            <span>Personal details</span>
                        </li>
                        <li data-register-progress-step="2" @if ($registrationStartsAtPassword) aria-current="step" @endif>
                            <span class="register-progress-number">2</span>
                            <span>Secure account</span>
                        </li>
                    </ol>
                    <p class="register-progress-status" data-register-step-status aria-live="polite">
                        Step {{ $registrationStartsAtPassword ? 2 : 1 }} of 2: {{ $registrationStartsAtPassword ? 'Secure account' : 'Personal details' }}
                    </p>
                </div>

                <section class="register-step" data-register-stage="1" aria-labelledby="registration-stage-one-title">
                    <h3 class="register-step-title" id="registration-stage-one-title">Your personal details</h3>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="first_name">First Name <span class="field-requirement">Required</span></label>
                            <div class="input-wrap">
                                <i class="fa fa-user input-icon"></i>
                                <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" placeholder="Juan" autocomplete="given-name" required>
                            </div>
                            @error('first_name')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="last_name">Last Name <span class="field-requirement">Required</span></label>
                            <div class="input-wrap">
                                <i class="fa fa-user input-icon"></i>
                                <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Dela Cruz" autocomplete="family-name" required>
                            </div>
                            @error('last_name')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="email">Email Address <span class="field-requirement">Required</span></label>
                            <div class="input-wrap">
                                <i class="fa fa-envelope input-icon"></i>
                                <input id="email" type="email" name="email" value="{{ $invite ? $invite->email : old('email') }}" placeholder="you@email.com" autocomplete="email" {{ $invite ? 'readonly' : '' }} required>
                            </div>
                            @error('email')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-field">
                            <label for="phone">Phone Number <span class="field-requirement">Optional</span></label>
                            <div class="input-wrap">
                                <i class="fa fa-phone input-icon"></i>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="+63 912 345 6789" autocomplete="tel">
                            </div>
                            @error('phone')
                                <div class="field-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="terms-consent">
                        <input id="terms_accepted" type="checkbox" name="terms_accepted" value="1" required disabled aria-describedby="terms-consent-help terms-consent-feedback">
                        <label for="terms_accepted">I have read and accept the</label>
                        <a href="#registration-terms" data-terms-open>Terms and Conditions</a>
                        <span class="field-requirement">Required</span>
                    </div>
                    <p class="terms-consent-help" id="terms-consent-help" data-terms-consent-help>Read to the end of the Terms and Conditions to enable this checkbox.</p>
                    <div class="field-error terms-error" id="terms-consent-feedback" data-terms-feedback role="alert" aria-live="polite" tabindex="-1" @if (! $errors->has('terms_accepted')) hidden @endif>
                        @error('terms_accepted')
                            {{ $message }}
                        @enderror
                    </div>

                    <button type="button" class="btn-signin register-next-button" data-register-next>
                        Continue to password <i class="fa fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </section>

                <section class="register-step" data-register-stage="2" aria-labelledby="registration-stage-two-title">
                    <h3 class="register-step-title" id="registration-stage-two-title">Secure your account</h3>
                    <div class="form-field">
                        <label for="password">Password <span class="field-requirement">Required</span></label>
                        <div class="input-wrap">
                            <i class="fa fa-lock input-icon"></i>
                            <input id="password" type="password" name="password" placeholder="••••••••" autocomplete="new-password" minlength="8" maxlength="15" data-password-input required>
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility" onclick="const input = document.getElementById('password'); const value = input.type === 'password'; input.type = value ? 'text' : 'password'; this.innerHTML = value ? '<i class=\'fa fa-eye-slash\'></i>' : '<i class=\'fa fa-eye\'></i>';">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <div class="auth-password-requirements" data-password-requirements>
                            <p>Password must contain:</p>
                            <ul>
                                <li data-password-rule="length"><i class="fa fa-circle" aria-hidden="true"></i><span>8 to 15 characters</span><span class="sr-only" data-password-rule-status>Not met</span></li>
                                <li data-password-rule="uppercase"><i class="fa fa-circle" aria-hidden="true"></i><span>At least one uppercase letter</span><span class="sr-only" data-password-rule-status>Not met</span></li>
                                <li data-password-rule="lowercase"><i class="fa fa-circle" aria-hidden="true"></i><span>At least one lowercase letter</span><span class="sr-only" data-password-rule-status>Not met</span></li>
                                <li data-password-rule="number"><i class="fa fa-circle" aria-hidden="true"></i><span>At least one number</span><span class="sr-only" data-password-rule-status>Not met</span></li>
                                <li data-password-rule="symbol"><i class="fa fa-circle" aria-hidden="true"></i><span>At least one symbol</span><span class="sr-only" data-password-rule-status>Not met</span></li>
                            </ul>
                        </div>
                        @error('password')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label for="password_confirmation">Confirm Password <span class="field-requirement">Required</span></label>
                        <div class="input-wrap">
                            <i class="fa fa-lock input-icon"></i>
                            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" autocomplete="new-password" minlength="8" maxlength="15" required>
                        </div>
                        @error('password_confirmation')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="register-step-actions">
                        <button type="button" class="btn-register-back" data-register-back>
                            <i class="fa fa-arrow-left" aria-hidden="true"></i> Back
                        </button>
                        <button type="submit" class="btn-signin">
                            <i class="fa fa-user-plus" aria-hidden="true"></i>
                            Create Account
                        </button>
                    </div>
                </section>
            </form>

            <div class="divider">or</div>

            <p class="auth-link" data-register-account-link>
                Already have an account?&nbsp;
                <a href="{{ route('login') }}">Sign In</a>
            </p>
        </div>
    </div>
</div>

<dialog class="terms-dialog" id="registration-terms" aria-labelledby="terms-dialog-title">
    <div class="terms-dialog-header">
        <h2 id="terms-dialog-title">Terms and Conditions</h2>
        <button type="button" class="terms-dialog-close" data-terms-close aria-label="Close Terms and Conditions">
            <i class="fa fa-xmark"></i>
        </button>
    </div>
    <div class="terms-dialog-content" data-terms-scroll tabindex="0" aria-label="Terms and Conditions. Scroll to the end to enable acceptance.">
        <p>These Terms explain the rules for using MCTBS (Motal and Contero's Transient Booking System) to create accounts, view transient properties, request stays, and manage property listings. Read them together with the details and rules shown for each property and booking.</p>
        <section>
            <h3>1. Registration and account information</h3>
            <p>Give your correct name and email address, and keep your contact details up to date. A phone number is optional unless a booking or property specifically requires it. Use only your own account or an account created for you through an MCTBS invitation. Keep your password private and tell the Account Admin if you think someone else has accessed your account. Owners and staff must use their invited account only for the role and properties assigned to them.</p>
        </section>
        <section>
            <h3>2. Guest and property-owner responsibilities</h3>
            <p>Guests are responsible for checking the property description, dates, guest count, displayed price, included amenities, and property rules before sending a request. Provide truthful information and follow the confirmed booking details. Property owners and authorized staff are responsible for keeping their listings, availability, rates, and property-specific rules accurate, and for reviewing requests and payment submissions for the properties they manage. Ask the property owner to clarify any listing detail that is unclear before booking.</p>
        </section>
        <section>
            <h3>3. Booking requests and reservation confirmation</h3>
            <p>Sending a booking request does not reserve the property. Requests are reviewed by the owner or authorized staff and may be accepted or declined. When a request is accepted, MCTBS shows the required downpayment and any payment deadline. The reservation becomes confirmed only after the required downpayment is received and approved in MCTBS. Check the booking status and instructions in your account; do not treat a pending request or an unverified payment as a confirmed reservation.</p>
        </section>
        <section>
            <h3>4. Payments and cancellations</h3>
            <p>Follow the amount, deadline, and payment instructions shown for your booking. The MCTBS payment form currently accepts GCash and bank transfer submissions with payment details or proof for review. A payment is not recorded as approved until it has been reviewed in the system. Keep your own transaction confirmation.</p>
            <p>MCTBS allows guests to cancel pending requests and upcoming accepted or confirmed bookings. Owners or authorized staff may cancel pending, accepted, or confirmed bookings through the system. A cancellation is recorded with a reason. The current business information does not set one cancellation deadline or refund amount, eligibility rule, or processing time for every property. Ask the property owner what cancellation and refund terms apply before paying; do not assume a refund is automatic.</p>
        </section>
        <section>
            <h3>5. Staying at a property and house rules</h3>
            <p>Follow the rules shown for the specific property, respect the owner, staff, neighbors, and other guests, and use the property and its belongings carefully. Report damage or a safety concern to the owner or staff promptly. Property-specific charges are not the same for every listing; ask the owner about any charge you are unsure of before booking.</p>
            <p>For MTH properties, the owner-provided rules include quiet hours from 10:00 PM to 5:00 AM; no smoking inside rooms (smoking is allowed only on the balcony or terrace, with cigarette butts disposed of properly); no gambling or illegal drugs; and no disruptive behavior. Turn off taps, lights, gas, and appliances when not in use, keep doors locked, use the provided bins and sinks for waste, do not throw anything from a balcony, and keep kitchen utensils and equipment on the premises. Guests may be charged for damage they cause or for lost room keys under those property rules. These MTH rules do not automatically apply to other properties; follow the rules provided for your chosen property.</p>
        </section>
        <section>
            <h3>6. Reviews and proper use of MCTBS</h3>
            <p>If invited to leave feedback, make it honest, relevant to your stay, and respectful. Do not post someone else's private information, threats, harassment, knowingly false claims, spam, or content that is unlawful. Do not use MCTBS to impersonate another person, mislead users, interfere with the service, or make fraudulent booking or payment submissions. The process for reviewing or removing disputed reviews has not been specified.</p>
        </section>
        <section>
            <h3>7. Account access, suspension, and deactivation</h3>
            <p>Owners can deactivate their own accounts, and the Account Admin has account-management controls that can deactivate accounts. A deactivated account cannot use account features that require an active sign-in. The project has not documented general suspension grounds, advance notice, an appeal process, or a time for restoring access. Contact the Account Admin if you cannot access your account or believe it was deactivated by mistake.</p>
        </section>
        <section>
            <h3>8. Personal information</h3>
            <p>MCTBS uses the details you submit, such as your name, email, optional phone number, booking information, and payment submissions, to operate accounts, review bookings and payments, and communicate about them. The relevant property owner or authorized staff and the Account Admin can access information needed to manage the account or booking. Do not submit another person's personal information unless it is needed for the booking and you are allowed to provide it.</p>
            <p>A general retention period, deletion process, backup schedule, and complete list of any further information sharing have not been documented. Ask the Account Admin how your information is handled if you need more detail. These Terms do not promise a specific retention period or security outcome.</p>
        </section>
        <section>
            <h3>9. Questions and booking concerns</h3>
            <p>For a property, booking, payment, cancellation, or refund question, contact the owner or authorized staff for that booking through MCTBS Messages. For account access or use of MCTBS, contact the Account Admin through the available MCTBS assistance or messaging options. Include your booking reference where relevant, and do not send your password. No formal dispute-resolution steps or response times have been set; raise the concern with the relevant owner or Account Admin so they can review it.</p>
        </section>
        <section>
            <h3>10. Details still requiring confirmation</h3>
            <p>The project information does not include CHTH-specific house rules. Ask that property's owner for the applicable rules before booking. The project owner should confirm and publish any missing property rules, cancellation and refund terms, information-retention and deletion practices, account suspension or appeal process, and formal dispute and support procedures. Where those details are not shown or confirmed, these Terms do not create a promise or replace the information agreed for an individual booking.</p>
        </section>
        <section>
            <h3>11. Your acceptance</h3>
            <p>By selecting the acceptance checkbox, you confirm that you have read and agree to these Terms for use of MCTBS. You must reach the end of the Terms and select the checkbox before continuing registration. If you do not agree, do not continue creating an account.</p>
        </section>
        <p class="terms-scroll-hint" data-terms-scroll-hint>Scroll to the end of these Terms to enable the acceptance checkbox.</p>
    </div>
    <div class="terms-dialog-actions">
        <button type="button" class="btn-terms-close" data-terms-close>Close</button>
    </div>
</dialog>

<script>
    const termsDialog = document.getElementById('registration-terms');
    const termsContent = termsDialog.querySelector('[data-terms-scroll]');
    const termsCheckbox = document.getElementById('terms_accepted');
    const termsFeedback = document.querySelector('[data-terms-feedback]');
    const termsConsentHelp = document.querySelector('[data-terms-consent-help]');

    const enableTermsAcceptanceAtEnd = () => {
        const reachedEnd = termsContent.scrollTop + termsContent.clientHeight >= termsContent.scrollHeight - 1;
        if (!reachedEnd || !termsCheckbox.disabled) {
            return;
        }

        termsCheckbox.disabled = false;
        termsConsentHelp.textContent = 'You have reached the end. Select the checkbox to accept and continue.';
        termsContent.querySelector('[data-terms-scroll-hint]').textContent = 'You have reached the end. You can now close these Terms and select the acceptance checkbox.';
    };

    termsContent.addEventListener('scroll', enableTermsAcceptanceAtEnd);
    document.querySelector('[data-terms-open]').addEventListener('click', (event) => {
        event.preventDefault();
        termsDialog.showModal();
        enableTermsAcceptanceAtEnd();
        termsContent.focus();
    });

    document.querySelectorAll('[data-terms-close]').forEach((button) => {
        button.addEventListener('click', () => termsDialog.close());
    });

    termsDialog.addEventListener('click', (event) => {
        if (event.target === termsDialog) {
            termsDialog.close();
        }
    });

    termsCheckbox.addEventListener('change', () => {
        termsFeedback.textContent = '';
        termsFeedback.hidden = true;
    });
</script>
@endsection
