@php
    $pageLoaderFlow = session('page_loader_flow');
    $isPublicLandingPage = request()->routeIs('home') && ! $pageLoaderFlow;
    $loaderGreeting = match (true) {
        $pageLoaderFlow === 'login' => 'Welcome back to',
        $pageLoaderFlow === 'registration' => 'Welcome to',
        $pageLoaderFlow === 'logout' => 'Goodbye, see you again',
        $isPublicLandingPage => 'Welcome to',
        default => null,
    };
    $loaderMessage = $isPublicLandingPage ? 'where your Baguio escape begins.' : null;
    $isExtendedLoaderFlow = in_array($pageLoaderFlow, ['login', 'logout'], true);
    $minimumDisplayDuration = $isExtendedLoaderFlow ? 1500 : ($loaderGreeting ? 500 : 0);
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
        @if ($loaderMessage)
            <span class="page-loader-message">{{ $loaderMessage }}</span>
        @endif
        <span class="page-loader-progress" aria-hidden="true">
            <span class="page-loader-progress-bar"></span>
        </span>
    </div>
</div>
