<div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    @php
        $hasUnread = auth('company')->user()?->unreadNotifications()->count() > 0;
    @endphp

    @if ($hasUnread)
        <div class="flex justify-end border-b border-slate-100 px-5 py-3 sm:px-6">
            <button type="button" wire:click="markAllAsRead"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50">
                <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                Marcar todas como lidas
            </button>
        </div>
    @endif

    @forelse ($notifications as $notification)
        @php
            $type = $notification->data['type'] ?? 'default';
            $icon = match ($type) {
                'plan_renewal', 'plan_expired', 'pix_expired' => 'fa-solid fa-credit-card',
                'plan_contracted', 'payment_confirmed' => 'fa-solid fa-file-invoice-dollar',
                'registration_received' => 'fa-solid fa-store',
                default => 'fa-regular fa-bell',
            };
            $isUnread = is_null($notification->read_at);
        @endphp
        <div wire:key="portal-notification-{{ $notification->id }}"
             class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 last:border-b-0 sm:px-6 {{ $isUnread ? 'bg-red-50/30' : '' }}">
            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $isUnread ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500' }}">
                <i class="{{ $icon }}" aria-hidden="true"></i>
            </span>

            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-slate-800">{{ $notification->data['title'] ?? 'Notificação' }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                @if (! empty($notification->data['description']))
                    <p class="mt-1 text-xs text-slate-500">{{ $notification->data['description'] }}</p>
                @endif
                <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if ($isUnread)
                    <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                            title="Marcar como lida"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-emerald-600 transition hover:bg-emerald-50">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </div>
    @empty
        <div class="px-6 py-12 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-2xl text-slate-400">
                <i class="fa-regular fa-bell-slash" aria-hidden="true"></i>
            </span>
            <h2 class="mt-4 text-base font-extrabold text-slate-800">Nenhuma notificação encontrada</h2>
            <p class="mt-1 text-sm text-slate-500">Quando houver novidades sobre sua empresa, elas aparecerão aqui.</p>
        </div>
    @endforelse

    @if ($notifications->hasPages())
        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
