
@php
    $activeTab = $activeTab ?? 'profile';
@endphp

<nav class="profile-tabs" aria-label="Account settings">
    <a
        href="{{ route('profile.edit') }}"
        class="profile-tab{{ $activeTab === 'profile' ? ' active' : '' }}"
        @if ($activeTab === 'profile') aria-current="page" @endif
    >
        <i class="fa fa-user-pen" aria-hidden="true"></i>
        Profile
    </a>

    <a
        href="{{ route('profile.security') }}"
        class="profile-tab{{ $activeTab === 'security' ? ' active' : '' }}"
        @if ($activeTab === 'security') aria-current="page" @endif
    >
        <i class="fa fa-shield-halved" aria-hidden="true"></i>
        Session &amp; account
    </a>
</nav>
