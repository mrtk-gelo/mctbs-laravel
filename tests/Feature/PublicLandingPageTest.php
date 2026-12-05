<?php

use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the public home contains home and transient sections and returns ajax listing results', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-page-loader', false)
        ->assertSee('Welcome to')
        ->assertSee('src="'.asset('img/mctbs.png').'"', false)
        ->assertSee('Discover your Baguio escape')
        ->assertSeeInOrder([
            '<span class="page-loader-welcome">Welcome to</span>',
            '<span class="page-loader-emblem" aria-hidden="true">',
        ], false)
        ->assertDontSee('data-page-loader-skip', false)
        ->assertSee('page-loader-progress-bar', false)
        ->assertSee('data-minimum-duration="1500"', false)
        ->assertSee('data-finish-duration="300"', false)
        ->assertSee('data-transition-duration="650"', false)
        ->assertSee('data-search-loading', false)
        ->assertSee('transient-results-loading-indicator', false)
        ->assertSee('Updating transient homes')
        ->assertSee('data-scroll-section="home"', false)
        ->assertSee('data-scroll-section="transients"', false)
        ->assertSee('data-scroll-nav="transients"', false)
        ->assertSee('class="transients-hero"', false)
        ->assertSee('class="transients-search-card"', false);

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('home', ['q' => 'Baguio']))
        ->assertOk()
        ->assertDontSee('data-page-loader', false)
        ->assertDontSee('data-search-loading', false)
        ->assertSee('id="transient-results"', false)
        ->assertDontSee('<x-shell', false);
});

test('public transient browsing pages show route-specific loaders without delaying navigation', function () {
    $owner = User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Browse',
        'last_name' => 'Owner',
        'email' => 'browse-owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Loader House',
        'address' => '1 Loader Road',
        'city' => 'Baguio',
        'contact_number' => '5551234',
        'is_active' => true,
    ]);
    $unit = Unit::create([
        'house_id' => $house->house_id,
        'unit_type' => 'Loader Unit',
        'capacity' => 2,
        'price' => 1000,
        'status' => 'Available',
    ]);

    $this->get(route('public.transients'))
        ->assertSee('data-page-loader', false)
        ->assertSee('Find a Baguio stay')
        ->assertSee('Browse transient homes across Baguio City.')
        ->assertSee('data-minimum-duration="250"', false);

    $this->get(route('public.house', $house))
        ->assertSee('data-page-loader', false)
        ->assertSee('Explore this home')
        ->assertSee('See its spaces, amenities, and guest reviews.')
        ->assertSee('data-minimum-duration="250"', false);

    $this->get(route('public.unit', $unit))
        ->assertSee('data-page-loader', false)
        ->assertSee('Your stay starts here')
        ->assertSee('Take a closer look at this space.')
        ->assertSee('data-minimum-duration="250"', false);

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('public.transients', ['q' => 'Baguio']))
        ->assertDontSee('data-page-loader', false)
        ->assertSee('id="transient-results"', false);
});

test('guest navigation places transient browsing before bookings and keeps bookings outside the home sections', function () {
    $guest = User::create([
        'role_id' => Role::where('name', 'Guest')->firstOrFail()->role_id,
        'first_name' => 'Public',
        'last_name' => 'Guest',
        'email' => 'public-guest@example.com',
        'password' => 'GuestPass123!',
        'is_active' => true,
    ]);

    $response = $this->actingAs($guest)->get(route('home'))->assertOk();
    $html = $response->getContent();
    $navigationStart = strpos($html, '<div class="topnav-center">');
    $navigationEnd = strpos($html, '</div>', $navigationStart);
    $navigation = substr($html, $navigationStart, $navigationEnd - $navigationStart);

    expect(strpos($navigation, 'data-scroll-nav="transients"'))
        ->toBeLessThan(strpos($navigation, 'href="'.route('guest.dashboard').'"'))
        ->and(substr_count($html, 'data-scroll-section='))
        ->toBe(2)
        ->and($html)
        ->toContain('guest/dashboard');
});

test('the public home shows three transient houses and links to the complete listing', function () {
    $owner = User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Listing',
        'last_name' => 'Owner',
        'email' => 'listing-owner@example.com',
        'password' => 'OwnerPass123!',
        'is_active' => true,
    ]);

    foreach (range(1, 4) as $number) {
        TransientHouse::create([
            'owner_id' => $owner->user_id,
            'name' => "Listing House {$number}",
            'address' => '10 Test Road',
            'city' => 'Baguio',
            'contact_number' => '5551234',
            'is_active' => true,
        ]);
    }

    $houseNamesInResults = function (string $html): array {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $names = [];

        foreach ((new DOMXPath($document))->query('//*[@id="transient-results"]//h3') as $heading) {
            $names[] = trim($heading->textContent);
        }

        return $names;
    };

    $homeResponse = $this->get(route('home'))->assertOk();
    expect($houseNamesInResults($homeResponse->getContent()))
        ->toBe(['Listing House 4', 'Listing House 3', 'Listing House 2']);

    $homeResponse
        ->assertSee('View More Transient')
        ->assertSee('href="'.route('public.transients').'"', false);

    $ajaxResponse = $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('home'))
        ->assertOk()
        ->assertSee('View More Transient');
    expect($houseNamesInResults($ajaxResponse->getContent()))
        ->toBe(['Listing House 4', 'Listing House 3', 'Listing House 2']);

    $this->get(route('public.transients'))
        ->assertSee('Listing House 1')
        ->assertSee('Listing House 2')
        ->assertSee('Listing House 3')
        ->assertSee('Listing House 4');

    TransientHouse::where('name', 'Listing House 1')->delete();

    $homeAfterDeletion = $this->get(route('home'))->assertOk();
    expect($houseNamesInResults($homeAfterDeletion->getContent()))
        ->toBe(['Listing House 4', 'Listing House 3', 'Listing House 2']);

    $homeAfterDeletion
        ->assertDontSee('View More Transient');
});

test('the public home footer shows the updated contact email without a staff login link', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="site-footer"', false)
        ->assertSee('Contact us')
        ->assertSee('Baguio City, Benguet, Philippines')
        ->assertDontSee('mailto:hello@example.com', false)
        ->assertSee('mailto:mctbs.proj@gmail.com', false)
        ->assertSee('mctbs.proj@gmail.com')
        ->assertDontSee('Owner and staff login')
        ->assertSee('All rights reserved.')
        ->assertDontSee('Back to top')
        ->assertDontSee('facebook.com', false);
});

test('staff users are redirected from public browsing pages to their dashboard', function () {
    $staff = User::create([
        'role_id' => Role::where('name', 'Staff')->firstOrFail()->role_id,
        'first_name' => 'Public',
        'last_name' => 'Staff',
        'email' => 'public-staff@example.com',
        'password' => 'Password123!',
        'is_active' => true,
    ]);
    $owner = User::create([
        'role_id' => Role::where('name', 'Owner')->firstOrFail()->role_id,
        'first_name' => 'Public',
        'last_name' => 'Owner',
        'email' => 'public-owner@example.com',
        'password' => 'Password123!',
        'is_active' => true,
    ]);
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Public House',
        'address' => '1 Public Road',
        'city' => 'Baguio',
        'contact_number' => '5550000',
        'is_active' => true,
    ]);
    $unit = Unit::create([
        'house_id' => $house->house_id,
        'unit_type' => 'Public Unit',
        'capacity' => 2,
        'price' => 1000,
        'status' => 'Available',
    ]);

    $this->actingAs($staff)
        ->get(route('home'))
        ->assertRedirect(route('staff.dashboard'));
    $this->get(route('public.transients'))
        ->assertRedirect(route('staff.dashboard'));
    $this->get(route('public.house', $house))
        ->assertRedirect(route('staff.dashboard'));
    $this->get(route('public.unit', $unit))
        ->assertRedirect(route('staff.dashboard'));
});

test('the public home footer is shown to signed-in guests but hidden from owner and staff accounts', function () {
    $makeUser = fn (string $role, string $email) => User::create([
        'role_id' => Role::where('name', $role)->firstOrFail()->role_id,
        'first_name' => 'Footer',
        'last_name' => $role,
        'email' => $email,
        'password' => 'Password123!',
        'is_active' => true,
    ]);

    $this->actingAs($makeUser('Guest', 'footer-guest@example.com'))->get(route('home'))
        ->assertOk()
        ->assertSee('class="site-footer"', false)
        ->assertSee('Need help?')
        ->assertDontSee('Owner and staff login');

    $this->actingAs($makeUser('Owner', 'footer-owner@example.com'))->get(route('home'))
        ->assertOk()
        ->assertDontSee('class="site-footer"', false);
});

test('the footer is not rendered on other public pages', function () {
    $this->get(route('public.transients'))
        ->assertOk()
        ->assertDontSee('class="site-footer"', false);
});
