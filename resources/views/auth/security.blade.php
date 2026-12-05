
<x-shell title="Session &amp; Account | MCTBS">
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
        <a href="{{ route('profile.edit') }}" class="text-muted fs-sm profile-back-link">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            Back to profile
        </a>

        {{-- Page Header --}}
        <div class="page-header">
            <h1>Session &amp; account</h1>
            <p>Manage your password and account security.</p>
        </div>

        {{-- Account Settings Navigation --}}
        @include('partials.account-settings-tabs', ['activeTab' => 'security'])

        {{-- Password Management --}}
        <section class="card profile-settings-card">

            <form method="POST"
                  action="{{ route('profile.password.update') }}"
                  class="profile-settings-form">

                @csrf
                @method('PUT')

                {{-- Section Header --}}
                <div class="profile-identity-header">
                    <span class="profile-section-icon" aria-hidden="true">
                        <i class="fa fa-shield-halved"></i>
                    </span>

                    <div>
                        <strong>Password</strong>
                        <small>Use a strong password you have not used elsewhere.</small>
                    </div>
                </div>

                <div class="card-body profile-form-body">

                    {{-- Current Password --}}
                    <fieldset class="profile-fieldset">
                        <legend>Verify it is you</legend>

                        <div class="form-group profile-field-narrow">
                            <label for="current_password">
                                Current password
                                <span class="field-requirement">Required</span>
                            </label>

                            <input
                                id="current_password"
                                type="password"
                                name="current_password"
                                autocomplete="current-password"
                                required
                            >

                            @error('current_password')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </fieldset>

                    {{-- New Password --}}
                    <fieldset class="profile-fieldset">
                        <legend>New password</legend>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">
                                    New password
                                    <span class="field-requirement">Required</span>
                                </label>

                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    maxlength="15"
                                    aria-describedby="password-rules"
                                    required
                                >

                                @error('password')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="password_confirmation">
                                    Confirm new password
                                    <span class="field-requirement">Required</span>
                                </label>

                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    minlength="8"
                                    maxlength="15"
                                    required
                                >
                            </div>
                        </div>

                        <small id="password-rules" class="form-hint">
                            8 to 15 characters, with uppercase and lowercase letters,
                            a number, and a symbol.
                        </small>
                    </fieldset>

                </div>

                {{-- Password Action --}}
                <div class="profile-save-bar profile-save-bar--end">
                    <button type="submit" class="btn btn-primary">
                        Update password
                    </button>
                </div>

            </form>
        </section>

        {{-- Owner-only Account Deactivation --}}
        @if ($user->role->name === 'Owner')
            <section class="card profile-settings-card profile-danger-zone">

                <div class="profile-identity-header">
                    <span class="profile-section-icon profile-section-icon--danger"
                          aria-hidden="true">
                        <i class="fa fa-user-slash"></i>
                    </span>

                    <div>
                        <strong>Deactivate account</strong>
                        <small>
                            Deactivation immediately prevents account access.
                            Your properties, units, and historical booking records remain intact.
                        </small>
                    </div>
                </div>
                @if ($errors->has('deactivation'))
                    <div class="alert alert-danger" role="alert">
                        <strong>{{ $errors->first('deactivation') }}</strong>

                        @if (session('deactivation_blockers'))
                            <ul class="mb-0 mt-2">
                                @foreach (session('deactivation_blockers') as $blocker)
                                    <li>
                                        {{ $blocker['summary'] }}
                                        <br>
                                        <small>{{ $blocker['guidance'] }}</small>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
                <form method="POST"
                      action="{{ route('profile.deactivate') }}"
                      onsubmit="return confirm('Deactivate your account? You will be logged out and cannot access MCTBS until an Account Admin restores it.')">

                    @csrf

                    <div class="card-body profile-form-body">
                        <div class="form-group profile-field-narrow">
                            <label for="deactivate-current-password">
                                Current password
                                <span class="field-requirement">Required</span>
                            </label>

                            <input
                                id="deactivate-current-password"
                                type="password"
                                name="current_password"
                                autocomplete="current-password"
                                required
                            >
                        </div>
                    </div>

                    <div class="profile-save-bar profile-save-bar--end">
                        <button type="submit" class="btn btn-danger">
                            Deactivate Account
                        </button>
                    </div>

                </form>
            </section>
        @endif

    </main>
</x-shell>
