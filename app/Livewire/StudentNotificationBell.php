<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Notifications')]
class StudentNotificationBell extends Component
{
    public bool $open = false;

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.student-notification-bell', [
            'unreadCount' => $user?->unreadNotifications()->count() ?? 0,
            'notifications' => $user?->notifications()->latest()->limit(8)->get() ?? collect(),
        ]);
    }

    public function markAsRead(string $notificationId): void
    {
        $notification = $this->currentUserNotification($notificationId);

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()?->unreadNotifications()->update(['read_at' => now()]);
    }

    private function currentUserNotification(string $notificationId): DatabaseNotification
    {
        return auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();
    }
}
