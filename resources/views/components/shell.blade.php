@props(['title' => 'MCTBS', 'footer' => false, 'chatUnit' => null, 'chatHouse' => null, 'preloadImage' => null])
@php
    $isPublicBrowsingPage = request()->routeIs('home', 'public.transients', 'public.house', 'public.unit');
    $referer = request()->headers->get('referer');
    $refererHost = $referer ? parse_url($referer, PHP_URL_HOST) : null;
    $isSameSiteNavigation = is_string($refererHost)
        && strcasecmp($refererHost, request()->getHost()) === 0;
    $shouldShowPageLoader = (request()->routeIs('home') && ! $isSameSiteNavigation)
        || session()->has('page_loader_flow');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('img/mctbs-icon-512.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @if ($preloadImage)
        <link rel="preload" as="image" href="{{ $preloadImage }}" type="image/webp" fetchpriority="high">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

@if ($shouldShowPageLoader)
    @include('partials.page-loader')
@endif

{{ $nav }}

<div class="page-wrapper">
    {{ $slot }}
</div>

@include('partials.system-interface')

@php
    $chatRole = auth()->user()?->role?->name;
    $isGuestUser = $chatRole === 'Guest';
    $canUseChat = in_array($chatRole, ['Guest', 'Owner', 'Staff'], true);
    $isConversationPage = request()->routeIs(
        'guest.conversations.*',
        'owner.conversations.*',
        'staff.conversations.*',
        'public.visitor-conversations.*'
    );
@endphp
@if (! $isConversationPage && ($canUseChat || (! auth()->check() && $isPublicBrowsingPage)))
    @include('partials.guest-chat-launcher', [
        'unit' => $chatUnit,
        'house' => $chatHouse ?? $chatUnit?->house,
    ])
@endif

@if ($footer && (! auth()->check() || $isGuestUser))
<footer class="site-footer" id="contact">
    <div class="container site-footer-grid">
        <div class="site-footer-col site-footer-about">
            <a href="{{ route('home') }}" class="site-footer-brand" aria-label="MCTBS home">
                <img class="brand-icon" src="{{ asset('img/mctbs-mark.png') }}" alt="">
                <span>MCTBS</span>
            </a>
            <p>Motal and Conteros Transient Booking System. Comfortable, well-kept transient homes in Baguio City, with simple online booking and clear confirmations.</p>
            <small class="site-footer-copy">&copy; {{ date('Y') }} Motal and Conteros Transient Booking System. All rights reserved.</small>
        </div>

        <div class="site-footer-col">
            <h3>Contact us</h3>
            <ul class="site-footer-contact">
                <li><i class="fa fa-location-dot" aria-hidden="true"></i><span>Baguio City, Benguet, Philippines</span></li>
                <li><i class="fa fa-envelope" aria-hidden="true"></i><a href="mailto:mctbs.proj@gmail.com">mctbs.proj@gmail.com</a></li>
                <li><i class="fa fa-phone" aria-hidden="true"></i><a href="tel:+639000000000">+63 900 000 0000</a></li>
                <li><i class="fa fa-clock" aria-hidden="true"></i><span>Daily, 8:00 AM to 8:00 PM</span></li>
            </ul>
        </div>

        <div class="site-footer-col">
            @guest
                <h3>Own or manage a property?</h3>
                <p>Sign in to manage your listings, bookings and reports.</p>
            @else
                <h3>Need help?</h3>
                <p>For questions about a booking or your account, reach us using the contact details on this page.</p>
            @endguest
        </div>
    </div>
</footer>
@endif

</body>
</html>