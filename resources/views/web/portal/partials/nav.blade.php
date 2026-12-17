@php
    $portalCompany = auth('company')->user();
    $portalUnread = $portalCompany?->unreadNotifications()->count() ?? 0;
@endphp

<div class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-4">
        <div class="flex flex-col gap-3 py-3 md:flex-row md:items-center md:justify-between">
            <a href="{{ route('web.portal.dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    <i class="fa-solid fa-store" aria-hidden="true"></i>
                </span>
                <span>
                    <span class="block text-[11px] font-bold uppercase tracking-wide text-slate-400">Área da empresa</span>
                    <span class="block text-sm font-extrabold text-slate-900">{{ $portalCompany?->alias_name }}</span>
                </span>
            </a>

            <nav class="flex flex-wrap items-center gap-1 text-xs font-bold">
                <a href="{{ route('web.portal.dashboard') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 transition {{ request()->routeIs('web.portal.dashboard') ? 'bg-red-50 text-red-600' : 'text-slate-600 hover:bg-slate-50 hover:text-red-600' }}">
                    <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                    Início
                </a>
                <a href="{{ route('web.portal.invoices') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 transition {{ request()->routeIs('web.portal.invoices') ? 'bg-red-50 text-red-600' : 'text-slate-600 hover:bg-slate-50 hover:text-red-600' }}">
                    <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                    Faturas
                </a>
                <a href="{{ route('web.portal.company') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 transition {{ request()->routeIs('web.portal.company') ? 'bg-red-50 text-red-600' : 'text-slate-600 hover:bg-slate-50 hover:text-red-600' }}">
                    <i class="fa-solid fa-building" aria-hidden="true"></i>
                    Meus dados
                </a>
                <a href="{{ route('web.portal.notifications') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 transition {{ request()->routeIs('web.portal.notifications') ? 'bg-red-50 text-red-600' : 'text-slate-600 hover:bg-slate-50 hover:text-red-600' }}">
                    <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    Notificações
                    @if ($portalUnread > 0)
                        <span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $portalUnread }}</span>
                    @endif
                </a>

                <form method="POST" action="{{ route('web.portal.logout') }}" class="ml-1">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-slate-600 transition hover:bg-slate-50 hover:text-red-600">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Sair
                    </button>
                </form>
            </nav>
        </div>
    </div>
</div>
