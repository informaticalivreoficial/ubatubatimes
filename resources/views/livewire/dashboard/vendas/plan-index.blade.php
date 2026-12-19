<div class="space-y-6">
    @section('title', $title)

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Vendas</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Formatos e Preços</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-tags"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Formatos e Preços</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Formulários exibidos na página pública
                        <a href="{{ route('web.anunciar') }}" target="_blank" rel="noopener" class="font-medium text-teal-700 underline decoration-teal-200 underline-offset-2 transition hover:text-teal-800">Anuncie</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Aviso --}}
    <div class="flex items-start gap-3 rounded-2xl border border-teal-100 bg-teal-50/60 px-4 py-3 text-xs leading-relaxed text-teal-800">
        <i class="fas fa-info-circle mt-0.5 text-teal-500"></i>
        <p>
            Deixe o preço em branco para exibir <strong>Sob consulta</strong>.
            Use <strong>Destaque</strong> para marcar o formato como “Mais procurado” e <strong>Ordem</strong> para definir a posição na página.
        </p>
    </div>

    {{-- Formatos --}}
    <div class="space-y-4">
        @forelse ($rows as $index => $row)
            <div
                wire:key="plan-{{ $row['id'] }}"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md"
            >
                <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 shrink-0 items-center justify-center rounded-xl bg-white px-2.5 text-xs font-bold text-slate-500 ring-1 ring-slate-200">
                            #{{ $row['id'] }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $row['name'] }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                <span class="rounded-full bg-white px-2 py-0.5 font-semibold text-teal-700 ring-1 ring-teal-100">
                                    {{ $row['price'] !== '' ? 'R$ ' . number_format((float) $row['price'], 2, ',', '.') : 'Sob consulta' }}
                                </span>
                                <span>{{ $row['size'] === '—' ? 'Tamanho não informado' : $row['size'] . ' px' }}</span>
                                @if ($row['highlight'])
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 ring-1 ring-amber-100">Mais procurado</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-4">
                        <x-forms.toggle wire:model="rows.{{ $index }}.highlight" :checked="$row['highlight']">
                            Destaque
                        </x-forms.toggle>
                        <x-forms.toggle wire:model="rows.{{ $index }}.active" :checked="$row['active']">
                            Ativo
                        </x-forms.toggle>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Descrição
                        </label>
                        <input
                            type="text"
                            maxlength="255"
                            wire:model="rows.{{ $index }}.description"
                            placeholder="Ex.: primeira dobra da home"
                            class="w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4 @error('rows.' . $index . '.description') border-red-300 focus:border-red-500 focus:ring-red-500/10 @else border-slate-200 focus:border-teal-500 focus:ring-teal-500/10 @enderror"
                        >
                        @error('rows.' . $index . '.description')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Preço (R$)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model="rows.{{ $index }}.price"
                            placeholder="Sob consulta"
                            class="w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4 @error('rows.' . $index . '.price') border-red-300 focus:border-red-500 focus:ring-red-500/10 @else border-slate-200 focus:border-teal-500 focus:ring-teal-500/10 @enderror"
                        >
                        @error('rows.' . $index . '.price')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Ordem
                        </label>
                        <input
                            type="number"
                            min="0"
                            max="999"
                            wire:model="rows.{{ $index }}.sort_order"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                        >
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                    <i class="fas fa-tags"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-700">Nenhum formato cadastrado</p>
                <p class="mt-1 text-xs text-slate-500">Cadastre formatos de anúncio para exibi-los na página Anuncie.</p>
            </div>
        @endforelse
    </div>

    {{-- Barra de salvar --}}
    <div class="sticky bottom-4 z-10 flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-slate-500">
            As alterações ficam disponíveis na página Anuncie assim que você salvar.
        </p>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
        >
            <i class="fas fa-check text-xs"></i>
            <span wire:loading.remove wire:target="save">Salvar formatos</span>
            <span wire:loading wire:target="save">Salvando...</span>
        </button>
    </div>
</div>
