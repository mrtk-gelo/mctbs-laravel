@php
    $isLoginPage = request()->routeIs('login', 'accadmin.login');
    $isLogoutLanding = request()->routeIs('home') && session('show_logout_loader', false);
    $loaderGreeting = match (true) {
        $isLoginPage => 'Welcome to',
        $isLogoutLanding => 'See you again',
        default => null,
    };
    $minimumDisplayDuration = $loaderGreeting ? 1500 : 0;
@endphp

<div
    class="page-loader"
    data-page-loader
    data-minimum-duration="{{ $minimumDisplayDuration }}"
    data-finish-duration="300"
    data-transition-duration="650"
    role="status"
    aria-label="{{ $loaderGreeting ? $loaderGreeting.' MCTBS' : 'MCTBS loading' }}"
>
    <div class="page-loader-content">
        @if ($loaderGreeting)
            <span class="page-loader-welcome">{{ $loaderGreeting }}</span>
        @endif
        <span class="page-loader-emblem" aria-hidden="true">
            <img src="{{ asset('img/mctbs.png') }}" alt="">
        </span>
        <span class="page-loader-progress" aria-hidden="true">
            <span class="page-loader-progress-bar"></span>
        </span>
    </div>
</div>
