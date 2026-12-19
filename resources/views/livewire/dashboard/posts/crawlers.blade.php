<div class="space-y-6" x-data>
    @section('title', 'Sincronizar Crawlers')

    {{-- Cabeçalho --}}
    <div class="min-w-0">
        <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
            <i class="fas fa-chevron-right text-[9px]"></i>
            <a href="{{ route('posts.index') }}" class="transition hover:text-teal-600">Posts</a>
            <i class="fas fa-chevron-right text-[9px]"></i>
            <span class="text-slate-600">Crawlers</span>
        </nav>

        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                <i class="fas fa-robot"></i>
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-800">Sincronizar Crawlers</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Selecione as fontes de notícias e envie para a fila de processamento.
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Fontes --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">
                            <i class="fas fa-rss mr-1.5 text-[12px] text-teal-500"></i>
                            Fontes de Notícias
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ count($selected) }} de {{ count($this->crawlers) }} selecionados
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="selectAll"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                        >
                            <i class="fas fa-check-double text-[11px]"></i>
                            Selecionar Todos
                        </button>
                        <button
                            type="button"
                            wire:click="deselectAll"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                        >
                            <i class="fas fa-times text-[11px]"></i>
                            Desmarcar
                        </button>
                    </div>
                </div>

                <ul class="divide-y divide-slate-100">
                    @foreach ($this->crawlers as $crawler)
                        @php $isSelected = in_array($crawler['id'], $selected, true); @endphp

                        <li
                            wire:key="crawler-{{ $crawler['id'] }}"
                            class="flex flex-col gap-3 p-4 transition sm:flex-row sm:items-center sm:p-5 {{ $isSelected ? 'bg-teal-50/40' : '' }}"
                        >
                            <label class="flex min-w-0 flex-1 cursor-pointer items-start gap-3">
                                <input
                                    type="checkbox"
                                    value="{{ $crawler['id'] }}"
                                    wire:model.live="selected"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                >
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-800">
                                        {{ $crawler['name'] }}
                                    </span>
                                    <span class="mt-0.5 block text-xs text-slate-500">
                                        {{ $crawler['description'] }}
                                    </span>
                                </span>
                            </label>

                            @if ($isSelected)
                                <span class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-semibold text-teal-700 ring-1 ring-teal-100 sm:self-center">
                                    <i class="fas fa-check text-[10px]"></i>
                                    Selecionado
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center self-start rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500 ring-1 ring-slate-200 sm:self-center">
                                    Aguardando
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="flex justify-end border-t border-slate-100 bg-slate-50/70 p-4 sm:px-5">
                    <button
                        type="button"
                        wire:click="sync"
                        wire:loading.attr="disabled"
                        wire:target="sync"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="sync" class="inline-flex items-center gap-2">
                            <i class="fas fa-sync-alt text-xs"></i>
                            Sincronizar Selecionados
                        </span>
                        <span wire:loading wire:target="sync" class="inline-flex items-center gap-2">
                            <i class="fas fa-spinner fa-spin text-xs"></i>
                            Enviando para fila...
                        </span>
                    </button>
                </div>
            </div>

            @if (!empty($results))
                <div class="rounded-2xl border border-emerald-200 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-emerald-100 bg-emerald-50/60 px-4 py-3 sm:px-5">
                        <i class="fas fa-check-circle text-emerald-600"></i>
                        <h2 class="text-sm font-semibold text-emerald-800">Resultado</h2>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($results as $result)
                            <li class="flex items-center gap-3 px-4 py-3 text-sm sm:px-5">
                                <i class="fas fa-paper-plane text-xs text-emerald-500"></i>
                                <span class="min-w-0 flex-1 truncate text-slate-700">{{ $result['name'] }}</span>
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-100">
                                    Enviado
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Informações --}}
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <i class="fas fa-info-circle text-sm"></i>
                    </span>
                    <h2 class="text-sm font-semibold text-slate-800">Informações</h2>
                </div>

                <h3 class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Como funciona?</h3>
                <ul class="mt-2 space-y-2.5 text-xs text-slate-600">
                    <li class="flex gap-2">
                        <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                        <span>Os crawlers são enviados para a <strong class="font-semibold text-slate-700">fila de processamento</strong> (queue).</span>
                    </li>
                    <li class="flex gap-2">
                        <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                        <span>Cada crawler busca notícias novas no site fonte.</span>
                    </li>
                    <li class="flex gap-2">
                        <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                        <span>Notícias duplicadas são automaticamente ignoradas.</span>
                    </li>
                    <li class="flex gap-2">
                        <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                        <span>As imagens são baixadas e convertidas para WebP.</span>
                    </li>
                </ul>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Crawlers disponíveis</h3>
                    <ul class="mt-2 space-y-2 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-100">{{ count($this->crawlers) }}</span>
                            fontes configuradas
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fas fa-clock text-slate-400"></i>
                            Timeout: 120s por crawler
                        </li>
                        <li class="flex items-center gap-2">
                            <i class="fas fa-redo text-slate-400"></i>
                            1 tentativa por execução
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
