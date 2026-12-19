<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $sortIcon = static function (string $field) use ($sortField, $sortDirection): string {
            return $sortField === $field
                ? ($sortDirection === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down')
                : 'fa-sort';
        };
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Vendas</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Anúncios</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-ad"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Anúncios</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $ads->count() }} {{ $ads->count() === 1 ? 'anúncio encontrado' : 'anúncios encontrados' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('vendas.ads.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Cadastrar Novo
        </a>
    </div>

    {{-- Filtros --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Pesquisar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                        <i class="fas fa-search text-sm"></i>
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Empresa, plano ou título..."
                        class="{{ $inputClass }} pl-10"
                    >
                </div>
            </div>

            @if ($search !== '')
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 px-3.5 text-xs font-semibold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                >
                    <i class="fas fa-times text-xs"></i>
                    Limpar
                </button>
            @endif
        </div>
    </div>

    {{-- Listagem --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sortBy('alias_name')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Empresa
                                <i class="fas {{ $sortIcon('alias_name') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sortBy('plan')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Plano
                                <i class="fas {{ $sortIcon('plan') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3 text-center">Preview</th>
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sortBy('start_date')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Período
                                <i class="fas {{ $sortIcon('start_date') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sortBy('active')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Status
                                <i class="fas {{ $sortIcon('active') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ads as $ad)
                        <tr wire:key="ad-{{ $ad->id }}" class="transition hover:bg-slate-50/70 {{ $ad->isActive() ? '' : 'bg-amber-50/40' }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-700">{{ $ad->company->alias_name }}</p>
                                @if ($ad->title)
                                    <p class="mt-0.5 max-w-[240px] truncate text-xs text-slate-400">{{ $ad->title }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $ad->plan->name }}</td>
                            <td class="px-4 py-3">
                                <div class="mx-auto flex h-12 w-20 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    @if ($ad->image)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($ad->image) }}" alt="{{ $ad->title ?: 'Preview do anúncio' }}" class="h-full w-full object-contain p-1">
                                    @else
                                        <i class="fas fa-image text-base text-slate-300"></i>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                {{ $ad->start_date?->format('d/m/Y') ?? '—' }}
                                <span class="mx-1 text-slate-300">a</span>
                                {{ $ad->end_date?->format('d/m/Y') ?? '∞' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($ad->isActive())
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Ativo
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Inativo
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('vendas.ads.edit', $ad) }}"
                                        title="Editar anúncio"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                                    >
                                        <i class="fas fa-pen text-xs"></i>
                                    </a>

                                    @if (auth()->user()?->isSuperAdmin())
                                        <button
                                            type="button"
                                            wire:click="delete({{ $ad->id }})"
                                            title="Excluir anúncio"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                        >
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i class="fas fa-ad"></i>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-600">Nenhum anúncio encontrado</p>
                                <p class="mt-1 text-xs text-slate-400">Ajuste a busca ou cadastre um novo anúncio.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
