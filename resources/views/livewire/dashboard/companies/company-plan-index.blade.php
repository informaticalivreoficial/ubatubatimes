<div class="space-y-6">
    @section('title', $title)

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <a href="{{ route('companies.index') }}" class="transition hover:text-teal-600">Empresas</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Planos do Guia</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-layer-group"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Planos do Guia</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ count($rows) }} {{ Str::plural('plano', count($rows)) }} cadastrado{{ count($rows) === 1 ? '' : 's' }}
                    </p>
                </div>
            </div>

            <p class="mt-3 max-w-3xl text-sm leading-relaxed text-slate-500">
                Planos recorrentes das empresas do
                <a href="{{ route('web.guiaUbatuba') }}" target="_blank" rel="noopener" class="font-medium text-teal-700 underline decoration-teal-200 underline-offset-2 transition hover:text-teal-800">
                    Guia de Ubatuba
                </a>.
                O cliente paga o plano e ganha os benefícios marcados abaixo até a data de validade.
            </p>
        </div>

        <button
            type="button"
            wire:click="createPlan"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Novo plano
        </button>
    </div>

    {{-- Lista de planos --}}
    <div class="space-y-5">
        @forelse ($rows as $index => $row)
            @php
                $periodLabel = match ($row['period']) {
                    'free' => 'Gratuito',
                    'yearly' => 'Anual',
                    default => 'Mensal',
                };

                $priceLabel = $row['period'] === 'free'
                    ? 'Gratuito'
                    : 'R$ ' . number_format((float) ($row['price'] ?: 0), 2, ',', '.') . ($row['period'] === 'yearly' ? '/ano' : '/mês');
            @endphp

            <div
                wire:key="company-plan-{{ $row['id'] }}"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md"
            >
                {{-- Cabeçalho do plano --}}
                <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 shrink-0 items-center justify-center rounded-xl bg-white px-2.5 text-xs font-bold text-slate-500 ring-1 ring-slate-200">
                            #{{ $row['id'] }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">
                                {{ $row['name'] ?: 'Plano sem nome' }}
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                <span class="rounded-full bg-white px-2 py-0.5 font-semibold text-teal-700 ring-1 ring-teal-100">
                                    {{ $priceLabel }}
                                </span>
                                <span>{{ $periodLabel }}</span>
                                <span class="text-slate-300">•</span>
                                <span>Ordem #{{ $row['sort_order'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-4">
                        <x-forms.toggle wire:model="rows.{{ $index }}.active" :checked="$row['active']">
                            Ativo
                        </x-forms.toggle>
                    </div>
                </div>

                {{-- Corpo do plano --}}
                <div class="grid gap-6 p-5 lg:grid-cols-12">
                    {{-- Dados principais --}}
                    <div class="space-y-5 lg:col-span-7">
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <i class="fas fa-info-circle text-teal-500"></i>
                            Informações do plano
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Nome do plano
                                </label>
                                <input
                                    type="text"
                                    wire:model="rows.{{ $index }}.name"
                                    placeholder="Ex.: Destaque"
                                    class="w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4 @error('rows.' . $index . '.name') border-red-300 focus:border-red-500 focus:ring-red-500/10 @else border-slate-200 focus:border-teal-500 focus:ring-teal-500/10 @enderror"
                                >
                                @error('rows.' . $index . '.name')
                                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Descrição
                                </label>
                                <textarea
                                    rows="2"
                                    wire:model="rows.{{ $index }}.description"
                                    placeholder="Resumo do que o plano oferece"
                                    class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                                ></textarea>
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
                                    class="w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:bg-white focus:ring-4 @error('rows.' . $index . '.price') border-red-300 focus:border-red-500 focus:ring-red-500/10 @else border-slate-200 focus:border-teal-500 focus:ring-teal-500/10 @enderror"
                                >
                                @error('rows.' . $index . '.price')
                                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                                @enderror
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Período
                                </label>
                                <select
                                    wire:model="rows.{{ $index }}.period"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                                >
                                    <option value="free">Gratuito</option>
                                    <option value="monthly">Mensal</option>
                                    <option value="yearly">Anual</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Limite de fotos
                                </label>
                                <input
                                    type="number"
                                    min="1"
                                    max="200"
                                    wire:model="rows.{{ $index }}.max_photos"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                                >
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

                    {{-- Recursos e benefícios --}}
                    <div class="space-y-5 lg:col-span-5 lg:border-l lg:border-slate-100 lg:pl-6">
                        <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <i class="fas fa-star text-amber-400"></i>
                            Recursos exclusivos
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                'featured' => ['Destaque', 'fas fa-star'],
                                'verified' => ['Verificado', 'fas fa-check-circle'],
                                'top_home' => ['Topo do Guia', 'fas fa-arrow-up'],
                                'analytics' => ['Relatório', 'fas fa-chart-line'],
                                'video' => ['Vídeo', 'fas fa-video'],
                            ] as $field => [$label, $icon])
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 {{ $loop->last ? 'sm:col-span-2' : '' }}">
                                    <span class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                        <i class="{{ $icon }} text-slate-400"></i>
                                        {{ $label }}
                                    </span>
                                    <x-forms.toggle wire:model="rows.{{ $index }}.{{ $field }}" :checked="$row[$field]" />
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Benefícios (um por linha)
                            </label>
                            <textarea
                                rows="5"
                                wire:model="rows.{{ $index }}.features_text"
                                placeholder="Um benefício por linha..."
                                class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm leading-relaxed text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                            ></textarea>
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                Cada linha vira um item na lista de benefícios do plano.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                    <i class="fas fa-layer-group"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-700">Nenhum plano cadastrado</p>
                <p class="mt-1 text-xs text-slate-500">Clique em “Novo plano” para começar.</p>
            </div>
        @endforelse
    </div>

    {{-- Barra de salvar --}}
    <div class="sticky bottom-4 z-10 flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-slate-500">
            As alterações ficam disponíveis no Guia e no site assim que você salvar.
        </p>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
        >
            <i class="fas fa-check text-xs"></i>
            <span wire:loading.remove wire:target="save">Salvar planos</span>
            <span wire:loading wire:target="save">Salvando...</span>
        </button>
    </div>
</div>
