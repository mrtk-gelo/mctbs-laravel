@php
    $isStaffInbox = $listType === 'staff';
    $guestName = $conversation->guest
        ? trim($conversation->guest->first_name.' '.$conversation->guest->last_name)
        : (trim((string) $conversation->visitor_name) ?: 'Public visitor');
    $avatarName = $conversation->house->name;
    $title = $conversation->house->name;
    $subtitle = $isStaffInbox
        ? $guestName.($conversation->unit ? ' · '.$conversation->unit->unit_type : '')
        : $conversation->unit?->unit_type;
    $previewMessage = $conversation->latestMessage;
    $previewSender = $conversation->house->name;
    if ($previewMessage?->sender_type === 'visitor') {
        $previewSender = $isStaffInbox ? $guestName : 'You';
    } elseif ($previewMessage?->sender_type !== 'assistant') {
        if ($previewMessage?->sender_id && (int) $previewMessage->sender_id === (int) auth()->id()) {
            $previewSender = 'You';
        } elseif ((int) ($previewMessage?->sender_id ?? 0) === (int) ($conversation->guest_user_id ?? 0) && $isStaffInbox) {
            $previewSender = $guestName;
        }
    }
    $previewText = $previewMessage
        ? $previewSender.': '.$previewMessage->message
        : 'No messages yet';
    $lastMessageAt = $previewMessage?->sent_at ?? $conversation->created_at;
    $isActive = (int) $activeConversationId === (int) $conversation->conversation_id;
    $conversationUrl = route($conversationRoute, array_merge(
        ['conversationId' => $conversation->conversation_id],
        $isStaffInbox ? request()->only(['filter', 'folder']) : request()->only('folder')
    ));
@endphp

<a
    class="chat-list-item{{ $isActive ? ' is-active' : '' }}"
    href="{{ $conversationUrl }}"
    data-chat-inbox-item
    data-chat-guest-name="{{ \Illuminate\Support\Str::lower($guestName) }}"
    data-chat-conversation-id="{{ $conversation->conversation_id }}"
    data-chat-unread="{{ ($conversation->unread_message_count ?? 0) > 0 ? 'true' : 'false' }}"
    data-chat-anonymous="{{ $conversation->guest_user_id === null ? 'true' : 'false' }}"
    @if ($isActive) aria-current="page" @endif
>
    <span class="chat-list-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($avatarName, 0, 1)) }}</span>
    <span class="chat-list-copy">
        <span class="chat-list-topline">
            <strong>{{ $title }}</strong>
            @if ($lastMessageAt)
                <time datetime="{{ $lastMessageAt->toIso8601String() }}" data-chat-time>{{ $lastMessageAt->diffForHumans() }}</time>
            @endif
        </span>
        @if ($conversation->subject)
            <span class="chat-list-subject">{{ $conversation->subject }}</span>
        @endif
        @if ($subtitle)
            <span class="chat-list-subtitle">{{ $subtitle }}</span>
        @endif
        @if ($isStaffInbox && $conversation->guest_user_id === null)
            <span class="chat-list-account-status"><i class="fa fa-user-slash" aria-hidden="true"></i> No account</span>
        @endif
        <span class="chat-list-preview" data-chat-preview>
            {{ \Illuminate\Support\Str::limit($previewText, 76) }}
        </span>
        @if (($conversation->unread_message_count ?? 0) > 0)
            <span class="chat-unread-count" aria-label="{{ $conversation->unread_message_count }} unread messages">{{ $conversation->unread_message_count > 9 ? '9+' : $conversation->unread_message_count }}</span>
        @endif
    </span>
</a>
