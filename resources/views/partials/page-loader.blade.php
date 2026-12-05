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
    $minimumDisplayDuration = request()->routeIs('home') ? 1500 : 250;
@endphp

<div
    class="page-loader"
    data-page-loader
    data-minimum-duration="{{ $minimumDisplayDuration }}"
    data-finish-duration="300"
    data-transition-duration="650"
>
    <div class="page-loader-content" role="status" aria-label="{{ $loaderCopy['welcome'] }} MCTBS">
        <span class="page-loader-emblem" aria-hidden="true">
            <img src="{{ asset('img/mctbs.png') }}" alt="">
        </span>
        <span class="page-loader-welcome">{{ $loaderCopy['welcome'] }}</span>
        <span class="page-loader-message">{{ $loaderCopy['message'] }}</span>
        <span class="page-loader-progress" aria-hidden="true">
            <span class="page-loader-progress-bar"></span>
        </span>
    </div>
    <button class="page-loader-skip" type="button" data-page-loader-skip>
        Continue to page
    </button>
</div>
