<span
    class="chat-launcher-unread-badge {{ $unreadMessageCount > 0 ? '' : 'chat-launcher-unread-badge--hidden' }}"
    wire:poll.5s
    @if ($unreadMessageCount > 0)
        title="{{ $unreadMessageCount }} unread messages"
        aria-label="{{ $unreadMessageCount }} unread messages"
    @else
        aria-hidden="true"
    @endif
>{{ $unreadMessageCount > 99 ? '99+' : ($unreadMessageCount > 0 ? $unreadMessageCount : '') }}</span>
