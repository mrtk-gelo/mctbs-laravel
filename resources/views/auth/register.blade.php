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

            @php($registrationStartsAtPassword = ! ($errors->has('first_name') || $errors->has('last_name') || $errors->has('email') || $errors->has('phone')) && ($errors->has('password') || $errors->has('password_confirmation') || $errors->has('terms_accepted')))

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

                    <div class="terms-consent">
                        <input id="terms_accepted" type="checkbox" name="terms_accepted" value="1" @checked(old('terms_accepted')) required>
                        <label for="terms_accepted">I have read and accept the</label>
                        <a href="#registration-terms" data-terms-open>Terms and Conditions</a>
                        <span class="field-requirement">Required</span>
                    </div>
                    @error('terms_accepted')
                        <div class="field-error terms-error">{{ $message }}</div>
                    @enderror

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
    <div class="terms-dialog-content">
        <p class="terms-draft-notice">Draft terms for MCTBS. These are a starting point and will be replaced with the final terms.</p>
        <section>
            <h3>Using your account</h3>
            <p>Provide accurate registration details, keep your password private, and use your account only for its intended purpose. You are responsible for activity carried out through your account and should contact the Account Admin if you believe it has been accessed without permission.</p>
        </section>
        <section>
            <h3>Transient listings and booking requests</h3>
            <p>MCTBS helps guests browse transient properties and submit booking requests. A submitted request is not a confirmed reservation; it remains subject to review by the property owner or authorized staff. Availability, rates, and property details should be confirmed through the information shown for the listing and booking.</p>
        </section>
        <section>
            <h3>Payments and booking policies</h3>
            <p>When a booking requires payment, follow the instructions shown in the system and submit genuine payment details or proof. Any applicable payment deadlines, cancellation terms, and other booking-specific policies are presented during the booking process and should be reviewed before proceeding.</p>
        </section>
        <section>
            <h3>Responsible use and account information</h3>
            <p>Do not submit false information, misuse another person’s account, interfere with the system, or use MCTBS for unlawful activity. Information you provide may be used to operate bookings and may be visible to the owner or authorized staff responsible for the relevant property.</p>
        </section>
        <section>
            <h3>Changes and support</h3>
            <p>These draft terms may be updated as the service changes. Contact the Account Admin or the property owner through the available channels if you have a question about your account or booking.</p>
        </section>
    </div>
    <div class="terms-dialog-actions">
        <button type="button" class="btn-terms-close" data-terms-close>Close</button>
    </div>
</dialog>

<script>
    const termsDialog = document.getElementById('registration-terms');

    document.querySelector('[data-terms-open]').addEventListener('click', (event) => {
        event.preventDefault();
        termsDialog.showModal();
    });

    document.querySelectorAll('[data-terms-close]').forEach((button) => {
        button.addEventListener('click', () => termsDialog.close());
    });

    termsDialog.addEventListener('click', (event) => {
        if (event.target === termsDialog) {
            termsDialog.close();
        }
    });
</script>
@endsection
