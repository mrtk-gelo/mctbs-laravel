@php
    $loaderCopy = match (true) {
        request()->routeIs('public.transients') => [
            'welcome' => 'Find a Baguio stay',
            'message' => 'Browse transient homes across Baguio City.',
        ],
        request()->routeIs('public.house') => [
            'welcome' => 'Explore this home',
            'message' => 'See its spaces, amenities, and guest reviews.',
        ],
        request()->routeIs('public.unit') => [
            'welcome' => 'Your stay starts here',
            'message' => 'Take a closer look at this space.',
        ],
        default => [
            'welcome' => 'Welcome to',
            'message' => 'Discover your Baguio escape',
        ],
    };
    $minimumDisplayDuration = request()->routeIs('home') ? 1100 : 0;
@endphp

<div
    class="page-loader"
    data-page-loader
    data-minimum-duration="{{ $minimumDisplayDuration }}"
    role="status"
    aria-label="{{ $loaderCopy['welcome'] }} MCTBS"
>
    <div class="page-loader-content">
        <span class="page-loader-emblem" aria-hidden="true">
            <img src="{{ asset('img/mctbs-mark.png') }}" alt="">
        </span>
        <span class="page-loader-welcome">{{ $loaderCopy['welcome'] }}</span>
        <strong class="page-loader-brand">MCTBS</strong>
        <span class="page-loader-message">{{ $loaderCopy['message'] }}</span>
        <span class="page-loader-progress" aria-hidden="true">
            <span class="page-loader-progress-bar"></span>
        </span>
    </div>
</div>
