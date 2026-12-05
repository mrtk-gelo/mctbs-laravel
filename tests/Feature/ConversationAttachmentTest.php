<?php

use App\Models\ConversationAttachment;
use App\Models\Role;
use App\Models\TransientHouse;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('guests and property teams can send private photo attachments in their conversation', function () {
    Mail::fake();
    Storage::fake('local');
    $owner = conversationAttachmentUser('Owner', 'attachment-owner@example.com');
    $guest = conversationAttachmentUser('Guest', 'attachment-guest@example.com');
    $otherOwner = conversationAttachmentUser('Owner', 'attachment-other-owner@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Photo House',
        'address' => '1 Photo Street',
        'city' => 'Baguio',
        'contact_number' => '5557000',
        'is_active' => true,
    ]);
    $conversation = app(ConversationService::class)->createForGuest($guest, $house->house_id);

    $this->actingAs($guest)
        ->post(route('guest.conversations.reply', $conversation->conversation_id), [
            'message' => 'Please check this receipt.',
            'attachments' => [UploadedFile::fake()->image('receipt.png')],
        ])
        ->assertRedirect();

    $guestAttachment = ConversationAttachment::query()->firstOrFail();
    Storage::disk('local')->assertExists($guestAttachment->path);

    $this->actingAs($owner)
        ->getJson(route('owner.conversations.updates', [
            'conversationId' => $conversation->conversation_id,
            'after' => 0,
        ]))
        ->assertJsonPath('messages.0.attachments.0.name', 'receipt.png')
        ->assertJsonPath('messages.0.attachments.0.url', route('owner.conversations.attachments.show', [
            'conversationId' => $conversation->conversation_id,
            'attachmentId' => $guestAttachment->attachment_id,
        ]));

    $this->actingAs($owner)
        ->get(route('owner.conversations.show', $conversation->conversation_id))
        ->assertSee(route('owner.conversations.attachments.show', [
            'conversationId' => $conversation->conversation_id,
            'attachmentId' => $guestAttachment->attachment_id,
        ]), false);

    $this->actingAs($owner)
        ->get(route('owner.conversations.attachments.show', [
            'conversationId' => $conversation->conversation_id,
            'attachmentId' => $guestAttachment->attachment_id,
        ]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->actingAs($otherOwner)
        ->get(route('owner.conversations.attachments.show', [
            'conversationId' => $conversation->conversation_id,
            'attachmentId' => $guestAttachment->attachment_id,
        ]))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('owner.conversations.store', $conversation->conversation_id), [
            'message' => 'Thanks, we received it.',
            'attachments' => [UploadedFile::fake()->image('reply.jpg')],
        ])
        ->assertRedirect();

    expect(ConversationAttachment::query()->count())->toBe(2);
});

test('anonymous visitors can send and retrieve private photo attachments', function () {
    Mail::fake();
    Storage::fake('local');
    $owner = conversationAttachmentUser('Owner', 'attachment-public-owner@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Public Photo House',
        'address' => '1 Public Photo Street',
        'city' => 'Baguio',
        'contact_number' => '5557002',
        'is_active' => true,
    ]);

    $this->post(route('public.visitor-conversations.store'), [
        'house_id' => $house->house_id,
        'name' => 'Photo Visitor',
        'email' => 'photo-visitor@example.com',
        'message' => 'Please see the attached image.',
        'attachments' => [UploadedFile::fake()->image('visitor-receipt.png')],
    ])->assertRedirect();

    $attachment = ConversationAttachment::query()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);

    $this->get(route('public.visitor-conversations.attachments.show', [
        'conversationId' => $attachment->message->conversation_id,
        'attachmentId' => $attachment->attachment_id,
    ]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $conversationId = $attachment->message->conversation_id;
    $this->flushSession();
    $this->get(route('public.visitor-conversations.attachments.show', [
        'conversationId' => $conversationId,
        'attachmentId' => $attachment->attachment_id,
    ]))
        ->assertNotFound();
});

test('conversation photo uploads reject non-image files without saving a message', function () {
    $owner = conversationAttachmentUser('Owner', 'attachment-validation-owner@example.com');
    $guest = conversationAttachmentUser('Guest', 'attachment-validation-guest@example.com');
    $house = TransientHouse::create([
        'owner_id' => $owner->user_id,
        'name' => 'Photo Validation House',
        'address' => '1 Validation Street',
        'city' => 'Baguio',
        'contact_number' => '5557001',
        'is_active' => true,
    ]);
    $conversation = app(ConversationService::class)->createForGuest($guest, $house->house_id);

    $this->actingAs($guest)
        ->post(route('guest.conversations.reply', $conversation->conversation_id), [
            'message' => 'Please check this document.',
            'attachments' => [UploadedFile::fake()->create('document.pdf', 200, 'application/pdf')],
        ])
        ->assertSessionHasErrors('attachments.0');

    expect($conversation->messages()->count())->toBe(0);
    $this->assertDatabaseCount('conversation_attachments', 0);
});

function conversationAttachmentUser(string $role, string $email): User
{
    return User::create([
        'role_id' => Role::query()->where('name', $role)->firstOrFail()->role_id,
        'first_name' => ucfirst($role),
        'last_name' => 'Attachment',
        'email' => $email,
        'password' => 'Password123!',
        'is_active' => true,
    ]);
}
