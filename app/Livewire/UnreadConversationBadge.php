<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ConversationService;
use Illuminate\View\View;
use Livewire\Component;

class UnreadConversationBadge extends Component
{
    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.unread-conversation-badge', [
            'unreadMessageCount' => $user instanceof User
                ? app(ConversationService::class)->unreadMessageCountFor($user)
                : 0,
        ]);
    }
}
