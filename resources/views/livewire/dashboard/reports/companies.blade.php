<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $summary = $report['summary'] ?? [];
        $planDistribution = $report['plans'] ?? [];
        $categories = $report['categories'] ?? [];
        $cities = $report['cities'] ?? [];
        $topCompanies = $report['top_companies'] ?? [];
        $leads = $report['leads'] ?? ['total' => 0, 'by_type' => []];
        $revenue = $report['revenue'] ?? ['total' => 0, 'paid_invoices' => 0];
        $rangeStart = $report['range']['start'] ?? null;
        $rangeEnd = $report['range']['end'] ?? null;

        $formatGrowth = static function (?float $growth): array {
            if ($growth === null) {
                return ['text' => 'Sem base anterior', 'class' => 'text-slate-400', 'icon' => 'fa-minus'];
            }

            $isUp = $growth >= 0;

            return [
                'text' => ($isUp ? '+' : '-') . number_format(abs($growth), 1, ',', '.') . '%',
                'class' => $isUp ? 'text-emerald-600' : 'text-red-600',
                'icon' => $isUp ? 'fa-arrow-up' : 'fa-arrow-down',
            ];
        };

        $companiesGrowth = $formatGrowth($summary['growth']['companies'] ?? null);
        $viewsGrowth = $formatGrowth($summary['growth']['views'] ?? null);
        $hasActiveFilters = (string) $period !== '30' || $status !== 'all' || $plan !== 'all';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Relatórios</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Empresas</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-building"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Relatório de Empresas</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $report['period_label'] ?? 'Últimos 30 dias' }}
                        @if ($rangeStart && $rangeEnd)
                            &middot; {{ $rangeStart->format('d/m/Y') }} a {{ $rangeEnd->format('d/m/Y') }}
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center">
            <button
                type="button"
                wire:click="loadData"
                wire:loading.attr="disabled"
                wire:target="loadData"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700 disabled:cursor-wait disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="loadData" class="inline-flex items-center gap-2">
                    <i class="fas fa-sync-alt text-xs"></i>
                    Atualizar
                </span>
                <span wire:loading wire:target="loadData" class="inline-flex items-center gap-2">
                    <i class="fas fa-spinner fa-spin text-xs"></i>
                    Atualizando...
                </span>
            </button>

            <a
                href="{{ route('reports.companies.pdf', ['period' => $period, 'status' => $status, 'plan' => $plan]) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
            >
                <i class="fas fa-file-pdf text-xs"></i>
                Exportar PDF
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="w-full sm:w-44">
                <label class="{{ $labelClass }}">Período</label>
                <select wire:model.live="period" class="{{ $inputClass }}">
                    <option value="7">Últimos 7 dias</option>
                    <option value="30">Últimos 30 dias</option>
                    <option value="90">Últimos 90 dias</option>
                    <option value="180">Últimos 180 dias</option>
                    <option value="365">Últimos 365 dias</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label class="{{ $labelClass }}">Status</label>
                <select wire:model.live="status" class="{{ $inputClass }}">
                    <option value="all">Todos</option>
                    <option value="active">Ativas</option>
                    <option value="inactive">Inativas</option>
                </select>
            </div>

            <div class="w-full sm:w-52">
                <label class="{{ $labelClass }}">Plano</label>
                <select wire:model.live="plan" class="{{ $inputClass }}">
                    <option value="all">Todos os planos</option>
                    <option value="none">Sem plano</option>
                    @foreach ($plans as $planOption)
                        <option value="{{ $planOption['id'] }}">{{ $planOption['name'] }}</option>
                    @endforeach
                </select>
            </div>

            @if ($hasActiveFilters)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 px-3.5 text-xs font-semibold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                >
                    <i class="fas fa-times text-xs"></i>
                    Limpar filtros
                </button>
            @endif
        </div>
    </div>

    {{-- Indicadores principais --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Empresas cadastradas</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        {{ number_format($summary['total'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <i class="fas fa-building"></i>
                </span>
            </div>
            <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold {{ $companiesGrowth['class'] }}">
                <i class="fas {{ $companiesGrowth['icon'] }} text-[10px]"></i>
                {{ $companiesGrowth['text'] }}
                <span class="font-normal text-slate-400">vs. período anterior</span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Ativas</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-emerald-600">
                        {{ number_format($summary['active'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fas fa-check-circle"></i>
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                {{ number_format($summary['inactive'] ?? 0, 0, ',', '.') }} inativas no período
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Visualizações</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        {{ number_format($summary['views'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                    <i class="fas fa-eye"></i>
                </span>
            </div>
            <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold {{ $viewsGrowth['class'] }}">
                <i class="fas {{ $viewsGrowth['icon'] }} text-[10px]"></i>
                {{ $viewsGrowth['text'] }}
                <span class="font-normal text-slate-400">vs. período anterior</span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Receita de planos</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        R$ {{ number_format($revenue['total'] ?? 0, 2, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <i class="fas fa-file-invoice-dollar"></i>
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                {{ number_format($revenue['paid_invoices'] ?? 0, 0, ',', '.') }} fatura(s) paga(s) no período
            </p>
        </div>
    </div>

    {{-- Indicadores secundários --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Verificadas</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['verified'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Em destaque</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['highlighted'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">No Guia</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['in_guide'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Planos pagos ativos</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['paid_plan_active'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="col-span-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-1">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Média views/empresa</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['average_views'] ?? 0, 1, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Gráfico --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                    <i class="fas fa-chart-area text-xs"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Evolução de cadastros</h2>
                    <p class="text-[11px] text-slate-400">
                        Agrupamento por {{ ($report['chart']['granularity'] ?? 'day') === 'month' ? 'mês' : 'dia' }}
                    </p>
                </div>
            </div>
            @if (!empty($labels))
                <span class="text-[11px] text-slate-400">{{ count($labels) }} pontos no gráfico</span>
            @endif
        </div>

        <div class="h-72 w-full" wire:ignore>
            <canvas id="companiesReportChart"></canvas>
        </div>
    </div>

    {{-- Contatos e canais --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <i class="fas fa-hand-pointer text-xs"></i>
                    </span>
                    <h2 class="text-sm font-semibold text-slate-800">Contatos gerados pelas empresas</h2>
                </div>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                    {{ number_format($leads['total'] ?? 0, 0, ',', '.') }}
                </span>
            </div>

            @forelse ($leads['by_type'] ?? [] as $leadType)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold text-slate-700">{{ $leadType['label'] }}</span>
                        <span class="text-slate-500">
                            {{ number_format($leadType['total'], 0, ',', '.') }}
                            <span class="text-slate-300">&middot;</span>
                            {{ number_format($leadType['share'], 1, ',', '.') }}%
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ $leadType['share'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhum contato registrado no período.</p>
            @endforelse

            <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                Contatos de todo o portal no período, independente dos filtros de cadastro.
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                    <i class="fas fa-layer-group text-xs"></i>
                </span>
                <h2 class="text-sm font-semibold text-slate-800">Distribuição por plano</h2>
            </div>

            @forelse ($planDistribution as $planRow)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="truncate font-semibold text-slate-700">{{ $planRow['name'] }}</span>
                        <span class="shrink-0 text-slate-500">
                            {{ number_format($planRow['total'], 0, ',', '.') }}
                            <span class="text-slate-300">&middot;</span>
                            {{ number_format($planRow['share'], 1, ',', '.') }}%
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-violet-500" style="width: {{ $planRow['percent'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhuma empresa encontrada no período.</p>
            @endforelse
        </div>
    </div>

    {{-- Categorias e cidades --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                    <i class="fas fa-folder text-xs"></i>
                </span>
                <h2 class="text-sm font-semibold text-slate-800">Empresas por categoria</h2>
            </div>

            @forelse ($categories as $category)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="truncate font-semibold text-slate-700">{{ $category['name'] }}</span>
                        <span class="shrink-0 text-slate-500">
                            {{ number_format($category['total'], 0, ',', '.') }}
                            <span class="text-slate-300">&middot;</span>
                            {{ number_format($category['views'], 0, ',', '.') }} views
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-teal-500" style="width: {{ $category['percent'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhuma empresa encontrada no período.</p>
            @endforelse
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <i class="fas fa-map-marker-alt text-xs"></i>
                </span>
                <h2 class="text-sm font-semibold text-slate-800">Empresas por cidade</h2>
            </div>

            @forelse ($cities as $city)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="truncate font-semibold text-slate-700">{{ $city['city'] }}</span>
                        <span class="shrink-0 text-slate-500">{{ number_format($city['total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-amber-500" style="width: {{ $city['percent'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhuma cidade informada no período.</p>
            @endforelse
        </div>
    </div>

    {{-- Top empresas --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                <i class="fas fa-trophy text-xs"></i>
            </span>
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Empresas mais visualizadas</h2>
                <p class="text-[11px] text-slate-400">Top 10 dentro dos filtros selecionados</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                        <th class="py-2 pr-4">Empresa</th>
                        <th class="py-2 pr-4">Categoria</th>
                        <th class="py-2 pr-4">Plano</th>
                        <th class="py-2 pr-4 text-right">Views</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4">Guia</th>
                        <th class="py-2 text-right">Cadastro</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topCompanies as $company)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="max-w-[260px] py-3 pr-4">
                                <a
                                    href="{{ route('companies.edit', $company['id']) }}"
                                    class="inline-flex items-center gap-1.5 font-semibold text-slate-700 transition hover:text-teal-700"
                                >
                                    <span class="truncate">{{ $company['name'] }}</span>
                                    @if ($company['verified'])
                                        <i class="fas fa-check-circle text-[11px] text-sky-500" title="Empresa verificada"></i>
                                    @endif
                                </a>
                            </td>
                            <td class="py-3 pr-4 text-xs text-slate-500">{{ $company['category'] }}</td>
                            <td class="py-3 pr-4">
                                <span class="inline-flex rounded-lg bg-violet-50 px-2 py-1 text-[11px] font-semibold text-violet-700">
                                    {{ $company['plan'] }}
                                </span>
                            </td>
                            <td class="py-3 pr-4 text-right font-semibold text-slate-700">
                                {{ number_format($company['views'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 pr-4">
                                @if ($company['status'])
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Ativa
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Inativa
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-xs">
                                @if ($company['guia'])
                                    <span class="font-semibold text-teal-700">Sim</span>
                                @else
                                    <span class="text-slate-400">Não</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap py-3 text-right text-xs text-slate-400">{{ $company['created_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">
                                Nenhuma empresa encontrada para os filtros selecionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            function renderCompaniesReportChart(labels, data) {
                const canvas = document.getElementById('companiesReportChart');

                if (!canvas || typeof Chart === 'undefined') {
                    return;
                }

                if (window.__companiesReportChart instanceof Chart) {
                    window.__companiesReportChart.destroy();
                }

                window.__companiesReportChart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Empresas',
                            data: data,
                            borderColor: 'rgb(13, 148, 136)',
                            backgroundColor: 'rgba(13, 148, 136, 0.10)',
                            borderWidth: 2,
                            tension: 0.35,
                            fill: true,
                            pointBackgroundColor: 'rgb(13, 148, 136)',
                            pointRadius: 3,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (context) {
                                        return ' ' + Number(context.parsed.y).toLocaleString('pt-BR') + ' empresas';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                },
                                grid: {
                                    color: 'rgba(148, 163, 184, 0.15)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            function extractPayload(event) {
                if (!event) {
                    return {};
                }

                if (Array.isArray(event)) {
                    return event[0] ?? {};
                }

                return event;
            }

            document.addEventListener('livewire:init', function () {
                renderCompaniesReportChart(@json($labels), @json($data));

                if (window.__companiesReportChartListener) {
                    return;
                }

                window.__companiesReportChartListener = true;

                Livewire.on('updateChart', function (event) {
                    const payload = extractPayload(event);

                    if (Array.isArray(payload.labels) && Array.isArray(payload.data)) {
                        renderCompaniesReportChart(payload.labels, payload.data);
                    }
                });
            });
        })();
    </script>
@endpush
