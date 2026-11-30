<?php

use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the public home contains home and transient sections and returns ajax listing results', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-scroll-section="home"', false)
        ->assertSee('data-scroll-section="transients"', false)
        ->assertSee('data-scroll-nav="transients"', false)
        ->assertSee('class="transients-hero"', false)
        ->assertSee('class="transients-search-card"', false);

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('home', ['q' => 'Baguio']))
        ->assertOk()
        ->assertSee('id="transient-results"', false)
        ->assertDontSee('<x-shell', false);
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

test('the public home footer shows contact details and the staff login link to visitors', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="site-footer"', false)
        ->assertSee('Contact us')
        ->assertSee('Baguio City, Benguet, Philippines')
        ->assertDontSee('mailto:hello@example.com', false)
        ->assertSee('Owner and staff login')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('All rights reserved.')
        ->assertDontSee('Back to top')
        ->assertDontSee('facebook.com', false);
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
