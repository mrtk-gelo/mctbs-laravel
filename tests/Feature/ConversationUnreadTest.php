<?php

use App\Models\ConversationParticipant;
use App\Models\Notification;
use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('opening a conversation clears unread messages for that user only', function () {
    $owner = unreadConversationUser('Owner', 'unread-owner@example.com');
    $guest = unreadConversationUser('Guest', 'unread-guest@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Unread House',
        'address' => '1 Unread Street',
        'city' => 'Baguio',
        'contact_number' => '5554000',
        'is_active' => true,
    ]);
    $conversation = app(ConversationService::class)->createForGuest($guest, $house->house_id);
    app(ConversationService::class)->sendMessage($guest, $conversation, 'Please help with my booking.');
    $ownerNotification = Notification::query()
        ->where('user_id', $owner->user_id)
        ->where('conversation_id', $conversation->conversation_id)
        ->firstOrFail();

    $this->actingAs($owner)
        ->get(route('owner.conversations.index'))
        ->assertOk()
        ->assertSee('1 unread')
        ->assertSee('aria-label="1 unread messages"', false);

    expect($ownerNotification->is_read)->toBeFalse();

    $this->actingAs($owner)
        ->get(route('owner.conversations.show', $conversation->conversation_id))
        ->assertOk();

    expect($ownerNotification->fresh()->is_read)->toBeTrue()
        ->and($ownerNotification->fresh()->read_at)->not->toBeNull();

    $ownerParticipant = $conversation->participants()->where('user_id', $owner->user_id)->firstOrFail();
    expect($ownerParticipant->last_read_message_id)->toBe($conversation->messages()->max('message_id'));

    $this->actingAs($owner)
        ->get(route('owner.conversations.index'))
        ->assertDontSee('aria-label="1 unread messages"', false);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'wire:name="unread-conversation-badge"',
            'class="chat-launcher-unread-badge chat-launcher-unread-badge--hidden"',
            'wire:poll.5s',
        ], false);

    $this->actingAs($guest)
        ->get(route('guest.conversations.index'))
        ->assertOk()
        ->assertDontSee('1 unread');

    $this->actingAs($guest)
        ->get(route('guest.conversations.show', $conversation->conversation_id))
        ->assertOk();
    $lastReadMessageId = $conversation->messages()->max('message_id');

    $this->actingAs($owner)
        ->post(route('owner.conversations.store', $conversation->conversation_id), [
            'message' => 'We are happy to help.',
        ])
        ->assertRedirect();

    $this->actingAs($guest)
        ->get(route('guest.conversations.index'))
        ->assertOk()
        ->assertSee('1 unread');

    $this->actingAs($guest)
        ->get(route('guest.conversations.updates', [
            'conversationId' => $conversation->conversation_id,
            'after' => $lastReadMessageId,
        ]))
        ->assertOk();

    $guestNotification = Notification::query()
        ->where('user_id', $guest->user_id)
        ->where('conversation_id', $conversation->conversation_id)
        ->firstOrFail();
    expect($guestNotification->is_read)->toBeTrue();

    $this->actingAs($guest)
        ->get(route('guest.conversations.index'))
        ->assertOk()
        ->assertDontSee('1 unread');
});

test('opening another property conversation does not advance a read cursor', function () {
    $owner = unreadConversationUser('Owner', 'unread-scope-owner@example.com');
    $otherOwner = unreadConversationUser('Owner', 'unread-scope-other@example.com');
    $guest = unreadConversationUser('Guest', 'unread-scope-guest@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Private House',
        'address' => '1 Private Street',
        'city' => 'Baguio',
        'contact_number' => '5555000',
        'is_active' => true,
    ]);
    $conversation = app(ConversationService::class)->createForGuest($guest, $house->house_id);

    $this->actingAs($otherOwner)
        ->get(route('owner.conversations.show', $conversation->conversation_id))
        ->assertForbidden();

    expect(ConversationParticipant::query()
        ->where('conversation_id', $conversation->conversation_id)
        ->where('user_id', $otherOwner->user_id)
        ->exists())->toBeFalse();
});

test('chat notifications have current timestamps and the floating launcher counts unread messages', function () {
    Mail::fake();
    $owner = unreadConversationUser('Owner', 'launcher-owner@example.com');
    $staff = unreadConversationUser('Staff', 'launcher-staff@example.com');
    $guest = unreadConversationUser('Guest', 'launcher-guest@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Launcher House',
        'address' => '1 Launcher Street',
        'city' => 'Baguio',
        'contact_number' => '5556000',
        'is_active' => true,
    ]);
    $owner->invitationsSent()->create([
        'house_id' => $house->house_id,
        'role_id' => Role::query()->where('name', 'Staff')->firstOrFail()->role_id,
        'email' => $staff->email,
        'token' => 'launcher-staff-token',
        'used_at' => now(),
        'expires_at' => now()->addDay(),
    ]);
    $conversation = app(ConversationService::class)->createForGuest($guest, $house->house_id, 'Arrival question');
    $service = app(ConversationService::class);
    $service->sendMessage($guest, $conversation, 'When can I check in?');
    $service->sendMessage($guest, $conversation, 'Is early check-in available?');

    $ownerNotification = Notification::query()
        ->where('user_id', $owner->user_id)
        ->where('conversation_id', $conversation->conversation_id)
        ->firstOrFail();
    expect(abs($ownerNotification->created_at->timestamp - now()->timestamp))->toBeLessThan(60);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertSee('class="guest-chat-launcher"', false)
        ->assertSee('>Chat</span>', false)
        ->assertSee('aria-label="2 unread messages"', false)
        ->assertSee(route('owner.conversations.show', $conversation->conversation_id), false)
        ->assertDontSee('>Messages</a>', false);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertSee('class="guest-chat-launcher"', false)
        ->assertSee('aria-label="2 unread messages"', false)
        ->assertSee(route('staff.conversations.show', $conversation->conversation_id), false)
        ->assertDontSee('>Messages</a>', false);

    $service->sendMessage($owner, $conversation, 'We will check availability for you.');
    $this->actingAs($guest)
        ->get(route('guest.dashboard'))
        ->assertSee('class="guest-chat-launcher"', false)
        ->assertSee('>Chat</span>', false)
        ->assertSee('aria-label="1 unread messages"', false);
});

function unreadConversationUser(string $role, string $email): User
{
    return User::create([
        'role_id' => Role::query()->where('name', $role)->firstOrFail()->role_id,
        'first_name' => ucfirst($role),
        'last_name' => 'Unread',
        'email' => $email,
        'password' => 'Password123!',
        'is_active' => true,
    ]);
}
