
@php
    $isGuestUser = $user->role->name === 'Guest';
    $backUrl = $isGuestUser ? route('guest.dashboard') : url($user->dashboardPath());
    $backLabel = $isGuestUser ? 'Back to bookings' : 'Back to dashboard';
@endphp

<x-shell title="Edit Profile | MCTBS">
    <x-slot:nav>
        @switch($user->role->name)
            @case('Account Admin')
                @include('partials.accadmin-nav', ['activePage' => 'profile'])
                @break
            @case('Owner')
                @include('partials.owner-nav', ['activePage' => 'profile'])
                @break
            @case('Staff')
                @include('partials.staff-nav', ['activePage' => 'profile'])
                @break
            @default
                @include('partials.nav', ['activePage' => 'profile'])
        @endswitch
    </x-slot:nav>

    <main class="container workspace-page profile-page">

        {{-- Go Back --}}
        <a href="{{ $backUrl }}" class="text-muted fs-sm profile-back-link">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            {{ $backLabel }}
        </a>

        {{-- Page Header --}}
        <div class="page-header">
            <h1>Profile</h1>
            <p>Manage your personal information and contact details.</p>
        </div>

        {{-- Account Settings Navigation --}}
        @include('partials.account-settings-tabs', ['activeTab' => 'profile'])

        {{-- Profile Information --}}
        <section class="card profile-settings-card" id="profile-information">

            <form method="POST"
                  action="{{ route('profile.update') }}"
                  class="profile-settings-form">

                @csrf
                @method('PUT')

                {{-- User Identity --}}
                <div class="profile-identity-header">
                    <span class="avatar-initials profile-avatar-lg" aria-hidden="true">
                        {{ $user->initials() }}
                    </span>

                    <div>
                        <strong>{{ $user->first_name }} {{ $user->last_name }}</strong>

                        <span class="profile-identity-role">
                            {{ $user->role?->displayName() ?? 'Member' }}
                        </span>

                        <small>
                            These details are shared with guests and teammates when you manage a booking or property.
                        </small>
                    </div>
                </div>

                <div class="card-body profile-form-body">

                    {{-- Personal Details --}}
                    <fieldset class="profile-fieldset">
                        <legend>Personal details</legend>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">
                                    First Name
                                    <span class="field-requirement">Required</span>
                                </label>

                                <input
                                    id="first_name"
                                    type="text"
                                    name="first_name"
                                    value="{{ old('first_name', $user->first_name) }}"
                                    maxlength="100"
                                    autocomplete="given-name"
                                    required
                                >

                                @error('first_name')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="last_name">
                                    Last Name
                                    <span class="field-requirement">Required</span>
                                </label>

                                <input
                                    id="last_name"
                                    type="text"
                                    name="last_name"
                                    value="{{ old('last_name', $user->last_name) }}"
                                    maxlength="100"
                                    autocomplete="family-name"
                                    required
                                >

                                @error('last_name')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                    {{-- Contact Information --}}
                    <fieldset class="profile-fieldset">
                        <legend>Contact</legend>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">
                                    Email Address
                                    <span class="field-requirement">Required</span>
                                </label>

                                <input
                                    id="email"
                                    type="email"
                                    value="{{ $user->email }}"
                                    readonly
                                    aria-describedby="email-help"
                                >

                                <small id="email-help" class="form-hint">
                                    Email changes are disabled so account verification remains valid.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="phone">
                                    Phone
                                    <span class="field-requirement">Optional</span>
                                </label>

                                <input
                                    id="phone"
                                    type="tel"
                                    name="phone"
                                    value="{{ old('phone', $user->phone) }}"
                                    maxlength="30"
                                    autocomplete="tel"
                                >

                                @error('phone')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                </div>

                {{-- Save Action --}}
                <div class="profile-save-bar">
                    <span class="text-muted fs-sm">
                        Your password is not required to update profile details.
                    </span>

                    <button type="submit" class="btn btn-primary">
                        Save profile
                    </button>
                </div>

            </form>
        </section>

    </main>
</x-shell>
