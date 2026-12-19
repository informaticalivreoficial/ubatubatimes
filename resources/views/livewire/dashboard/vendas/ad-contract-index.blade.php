<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $sortIcon = static function (string $field) use ($sortField, $sortDirection): string {
            return $sortField === $field
                ? ($sortDirection === 'asc' ? 'fa-arrow-up' : 'fa-arrow-down')
                : 'fa-sort';
        };
        $money = fn ($value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');

        $chips = [
            ''         => ['label' => 'Todos', 'dot' => 'bg-slate-400'],
            'running'  => ['label' => 'Em dia', 'dot' => 'bg-emerald-500'],
            'pending'  => ['label' => 'Aguardando pagamento', 'dot' => 'bg-amber-500'],
            'inactive' => ['label' => 'Inativos', 'dot' => 'bg-slate-400'],
        ];
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Vendas</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Contratos</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-file-signature"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Contratos</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $statusCounts['total'] }} {{ $statusCounts['total'] === 1 ? 'contrato encontrado' : 'contratos encontrados' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('vendas.contracts.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Novo contrato
        </a>
    </div>

    {{-- Indicadores --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total de contratos</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                    <i class="fas fa-file-signature text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-800">{{ $statusCounts['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Todos os contratos cadastrados</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Em dia</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fas fa-check-circle text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-emerald-600">{{ $statusCounts['running'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Vigentes e com pagamento em ordem</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Aguardando pagamento</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <i class="fas fa-hourglass-half text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-amber-600">{{ $statusCounts['pending'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Vigentes sem fatura paga</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Receita ativa</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <i class="fas fa-money-bill-wave text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-teal-700">{{ $money($activeRevenue) }}</p>
            <p class="mt-1 text-xs text-slate-500">Soma dos contratos pagos vigentes</p>
        </div>
    </div>

    {{-- Busca e filtros --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Pesquisar</label>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative min-w-0 flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                            <i class="fas fa-search text-sm"></i>
                        </span>
                        <input
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            placeholder="Empresa ou plano..."
                            class="{{ $inputClass }} pl-10"
                        >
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

            <div class="flex flex-wrap items-center gap-2">
                @foreach ($chips as $value => $chip)
                    @php
                        $count = $value === '' ? $statusCounts['total'] : ($statusCounts[$value] ?? 0);
                        $isActive = $status === $value;
                    @endphp
                    <button
                        type="button"
                        wire:click="setStatus('{{ $value }}')"
                        class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? 'border-slate-800 bg-slate-800 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700' }}"
                    >
                        <span class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-white/80' : $chip['dot'] }}"></span>
                        {{ $chip['label'] }}
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Listagem --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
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
                        <th class="px-4 py-3 text-right">
                            <button type="button" wire:click="sortBy('price')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Valor
                                <i class="fas {{ $sortIcon('price') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3 text-center">
                            <button type="button" wire:click="sortBy('start_date')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Período
                                <i class="fas {{ $sortIcon('start_date') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3 text-center">
                            <button type="button" wire:click="sortBy('active')" class="inline-flex items-center gap-1.5 transition hover:text-teal-700">
                                Status
                                <i class="fas {{ $sortIcon('active') }} text-[10px] text-slate-400"></i>
                            </button>
                        </th>
                        <th class="px-4 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($contracts as $contract)
                        @php
                            $effectiveStatus = ! $contract->isActive()
                                ? 'inactive'
                                : ($contract->hasValidPayment() ? 'running' : 'pending');
                        @endphp

                        <tr wire:key="contract-{{ $contract->id }}" class="transition hover:bg-slate-50/70 {{ $effectiveStatus !== 'running' ? 'bg-amber-50/30' : '' }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-700">{{ $contract->company?->alias_name ?? 'Empresa removida' }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">Contrato #{{ $contract->id }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium text-slate-600">{{ $contract->plan?->name ?? '—' }}</span>
                                @if ($contract->free)
                                    <span class="ml-1 inline-flex items-center rounded-lg bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700">Free</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">
                                {{ $contract->free ? 'Sem cobrança' : $money($contract->price) }}
                                @if ($contract->auto_renew && ! $contract->free)
                                    <p class="mt-0.5 text-[11px] font-normal text-slate-400">Renovação automática</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-xs text-slate-500">
                                {{ $contract->start_date?->format('d/m/Y') ?? '—' }}
                                <span class="mx-1 text-slate-300">a</span>
                                {{ $contract->end_date?->format('d/m/Y') ?? '∞' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($effectiveStatus === 'running')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Ativo
                                    </span>
                                @elseif ($effectiveStatus === 'pending')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Aguardando pagamento
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Inativo
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if (! $contract->free)
                                        <button
                                            type="button"
                                            wire:click="generateInvoice({{ $contract->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="generateInvoice({{ $contract->id }})"
                                            title="Gerar fatura"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:border-sky-300 hover:bg-sky-50 disabled:cursor-wait disabled:opacity-60"
                                        >
                                            <i class="fas fa-file-invoice text-xs"></i>
                                            Gerar fatura
                                        </button>
                                    @endif

                                    <a
                                        href="{{ route('vendas.contracts.edit', $contract) }}"
                                        title="Editar contrato"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                                    >
                                        <i class="fas fa-pen text-xs"></i>
                                    </a>

                                    @if (auth()->user()?->isSuperAdmin())
                                        <button
                                            type="button"
                                            wire:click="delete({{ $contract->id }})"
                                            title="Excluir contrato"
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
                                    <i class="fas fa-file-signature"></i>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-600">Nenhum contrato encontrado</p>
                                <p class="mt-1 text-xs text-slate-400">Ajuste a busca ou os filtros, ou cadastre um novo contrato.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
