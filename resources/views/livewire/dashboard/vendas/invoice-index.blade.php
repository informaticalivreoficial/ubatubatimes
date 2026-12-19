<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $money = fn ($value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');

        $chips = [
            ''         => ['label' => 'Todas', 'dot' => 'bg-slate-400', 'active' => 'border-slate-800 bg-slate-800 text-white'],
            'pending'  => ['label' => 'Pendentes', 'dot' => 'bg-amber-500', 'active' => 'border-amber-500 bg-amber-500 text-white'],
            'overdue'  => ['label' => 'Vencidas', 'dot' => 'bg-red-500', 'active' => 'border-red-500 bg-red-500 text-white'],
            'paid'     => ['label' => 'Pagas', 'dot' => 'bg-emerald-500', 'active' => 'border-emerald-500 bg-emerald-500 text-white'],
            'canceled' => ['label' => 'Canceladas', 'dot' => 'bg-slate-400', 'active' => 'border-slate-600 bg-slate-600 text-white'],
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
                <span class="text-slate-600">Faturas</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-file-invoice-dollar"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Faturas</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $summary['total'] }} {{ $summary['total'] === 1 ? 'fatura encontrada' : 'faturas encontradas' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('vendas.contracts.index') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
        >
            <i class="fas fa-file-signature text-xs"></i>
            Ver contratos
        </a>
    </div>

    {{-- Indicadores --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total de faturas</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                    <i class="fas fa-file-invoice text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-800">{{ $summary['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Valor total {{ $money($summary['amount']) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Em aberto</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <i class="fas fa-hourglass-half text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-amber-600">{{ $money($summary['open_amount']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $summary['open'] }} {{ $summary['open'] === 1 ? 'fatura pendente' : 'faturas pendentes' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Recebido</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fas fa-check-circle text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-emerald-600">{{ $money($summary['paid_amount']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $statusCounts['paid'] }} {{ $statusCounts['paid'] === 1 ? 'fatura paga' : 'faturas pagas' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Vencidas</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 text-red-500">
                    <i class="fas fa-exclamation-triangle text-sm"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-red-600">{{ $summary['overdue'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Aguardando regularização</p>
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
                        class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? $chip['active'] . ' shadow-sm' : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700' }}"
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
            <table class="w-full min-w-[880px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <th class="px-4 py-3">Empresa</th>
                        <th class="px-4 py-3 text-right">Valor</th>
                        <th class="px-4 py-3 text-center">Vencimento</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        @php
                            $effectiveStatus = $invoice->status === 'paid'
                                ? 'paid'
                                : ($invoice->status === 'canceled'
                                    ? 'canceled'
                                    : ($invoice->isOverdue() ? 'overdue' : 'pending'));
                        @endphp

                        <tr wire:key="invoice-{{ $invoice->id }}" class="transition hover:bg-slate-50/70 {{ $effectiveStatus === 'overdue' ? 'bg-red-50/30' : '' }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-700">{{ $invoice->company?->alias_name ?? 'Empresa removida' }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    @if ($invoice->contract?->plan)
                                        {{ $invoice->contract->plan->name }}
                                    @else
                                        Fatura avulsa
                                    @endif
                                    · #{{ $invoice->id }}
                                </p>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">
                                {{ $money($invoice->amount) }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-xs text-slate-500">
                                {{ $invoice->due_date?->format('d/m/Y') ?? '—' }}
                                @if ($effectiveStatus === 'paid' && $invoice->paid_at)
                                    <p class="mt-0.5 text-[11px] text-emerald-600">Pago em {{ $invoice->paid_at->format('d/m/Y') }}</p>
                                @elseif ($effectiveStatus === 'overdue' && $invoice->due_date)
                                    <p class="mt-0.5 text-[11px] text-red-500">
                                        {{ (int) abs($invoice->due_date->startOfDay()->diffInDays(now()->startOfDay())) }} dia(s) em atraso
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($effectiveStatus === 'paid')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Pago
                                    </span>
                                @elseif ($effectiveStatus === 'canceled')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Cancelado
                                    </span>
                                @elseif ($effectiveStatus === 'overdue')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                        Vencido
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Pendente
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($invoice->boleto_url)
                                        <a
                                            href="{{ $invoice->boleto_url }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Ver boleto"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:border-sky-300 hover:bg-sky-100"
                                        >
                                            <i class="fas fa-barcode text-xs"></i>
                                            Boleto
                                        </a>
                                    @elseif ($invoice->status === 'pending')
                                        <button
                                            type="button"
                                            wire:click="generateBoleto({{ $invoice->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="generateBoleto({{ $invoice->id }})"
                                            title="Gerar boleto"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:border-sky-300 hover:bg-sky-50 disabled:cursor-wait disabled:opacity-60"
                                        >
                                            <span wire:loading.remove wire:target="generateBoleto({{ $invoice->id }})" class="inline-flex items-center gap-1.5">
                                                <i class="fas fa-file-invoice text-xs"></i>
                                                Gerar boleto
                                            </span>
                                            <span wire:loading wire:target="generateBoleto({{ $invoice->id }})" class="inline-flex items-center gap-1.5">
                                                <i class="fas fa-spinner fa-spin text-xs"></i>
                                                Gerando...
                                            </span>
                                        </button>
                                    @endif

                                    @if ($invoice->status !== 'paid' && $invoice->status !== 'canceled')
                                        <button
                                            type="button"
                                            wire:click="markAsPaid({{ $invoice->id }})"
                                            wire:confirm="Marcar esta fatura como paga?"
                                            title="Marcar como paga"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50"
                                        >
                                            <i class="fas fa-check text-xs"></i>
                                            Pago
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="cancel({{ $invoice->id }})"
                                            wire:confirm="Deseja realmente cancelar esta fatura?"
                                            title="Cancelar fatura"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-red-600 transition hover:border-red-300 hover:bg-red-50"
                                        >
                                            <i class="fas fa-times text-xs"></i>
                                            Cancelar
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-slate-600">Nenhuma fatura encontrada</p>
                                <p class="mt-1 text-xs text-slate-400">Ajuste a busca ou o filtro de status.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
