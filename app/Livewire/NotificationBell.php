<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class NotificationBell extends Component
{
    public int $notificationLimit = 6;

    public function markAllRead(): void
    {
        auth()->user()->notifications()
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function loadMoreNotifications(): void
    {
        $this->notificationLimit += 6;
    }

    public function render(): View
    {
        $user = auth()->user();
        $notifications = $user->notifications()
            ->latest('created_at')
            ->limit($this->notificationLimit + 1)
            ->get();
        $hasMoreNotifications = $notifications->count() > $this->notificationLimit;

        return view('livewire.notification-bell', [
            'unreadNotificationCount' => $user->notifications()->where('is_read', false)->count(),
            'recentNotifications' => $notifications->take($this->notificationLimit),
            'hasMoreNotifications' => $hasMoreNotifications,
        ]);
    }
}
