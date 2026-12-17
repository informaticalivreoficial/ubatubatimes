<?php

namespace App\Livewire\Portal;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Lista de notificações da empresa autenticada na área do cliente.
 */
class Notifications extends Component
{
    use WithPagination;

    public function markAsRead($notificationId): void
    {
        $notification = Auth::guard('company')
            ->user()
            ->notifications()
            ->where('id', $notificationId)
            ->first();

        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        Auth::guard('company')->user()->unreadNotifications->markAsRead();
        $this->resetPage();
    }

    public function render()
    {
        $notifications = Auth::guard('company')
            ->user()
            ->notifications()
            ->latest()
            ->paginate(15);

        return view('livewire.portal.notifications', [
            'notifications' => $notifications,
        ]);
    }
}
