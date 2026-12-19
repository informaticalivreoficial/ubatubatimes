<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $summary = $report['summary'] ?? [];
        $types = $report['types'] ?? ['noticia' => 0, 'artigo' => 0, 'pagina' => 0];
        $categories = $report['categories'] ?? [];
        $authors = $report['authors'] ?? [];
        $topPosts = $report['top_posts'] ?? [];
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

        $postsGrowth = $formatGrowth($summary['growth']['posts'] ?? null);
        $viewsGrowth = $formatGrowth($summary['growth']['views'] ?? null);
        $hasActiveFilters = (string) $period !== '30' || $type !== 'all' || $status !== 'all';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Relatórios</span>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Posts</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-chart-line"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Relatório de Posts</h1>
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
                href="{{ route('reports.posts.pdf', ['period' => $period, 'type' => $type, 'status' => $status]) }}"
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
                <label class="{{ $labelClass }}">Tipo</label>
                <select wire:model.live="type" class="{{ $inputClass }}">
                    <option value="all">Todos os tipos</option>
                    <option value="noticia">Notícias</option>
                    <option value="artigo">Artigos</option>
                    <option value="pagina">Páginas</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label class="{{ $labelClass }}">Status</label>
                <select wire:model.live="status" class="{{ $inputClass }}">
                    <option value="all">Todos</option>
                    <option value="published">Publicados</option>
                    <option value="draft">Rascunhos</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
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

                <span class="inline-flex h-11 items-center gap-2 rounded-xl bg-slate-50 px-3.5 text-xs font-medium text-slate-500">
                    <i class="fas fa-filter text-[10px] text-teal-500"></i>
                    {{ number_format($types['noticia'] + $types['artigo'] + $types['pagina'], 0, ',', '.') }} posts no total
                </span>
            </div>
        </div>
    </div>

    {{-- Indicadores principais --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total de posts</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        {{ number_format($summary['total_posts'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <i class="fas fa-newspaper"></i>
                </span>
            </div>
            <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold {{ $postsGrowth['class'] }}">
                <i class="fas {{ $postsGrowth['icon'] }} text-[10px]"></i>
                {{ $postsGrowth['text'] }}
                <span class="font-normal text-slate-400">vs. período anterior</span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Publicados</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        {{ number_format($summary['published'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <i class="fas fa-check-circle"></i>
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                {{ ($summary['total_posts'] ?? 0) > 0 ? number_format((($summary['published'] ?? 0) / $summary['total_posts']) * 100, 1, ',', '.') : '0,0' }}% do total no período
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Rascunhos</p>
                    <p class="mt-1 text-3xl font-bold tracking-tight text-slate-800">
                        {{ number_format($summary['drafts'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <i class="fas fa-edit"></i>
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">Aguardando publicação</p>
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
    </div>

    {{-- Indicadores secundários --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Média de views/post</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['average_views'] ?? 0, 1, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Em destaque</p>
            <p class="mt-1 text-xl font-bold text-slate-800">
                {{ number_format($summary['highlighted'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Notícias</p>
            <p class="mt-1 text-xl font-bold text-sky-600">
                {{ number_format($types['noticia'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Artigos</p>
            <p class="mt-1 text-xl font-bold text-indigo-600">
                {{ number_format($types['artigo'] ?? 0, 0, ',', '.') }}
            </p>
        </div>
        <div class="col-span-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-1">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Páginas</p>
            <p class="mt-1 text-xl font-bold text-slate-600">
                {{ number_format($types['pagina'] ?? 0, 0, ',', '.') }}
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
                    <h2 class="text-sm font-semibold text-slate-800">Evolução de publicações</h2>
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
            <canvas id="postsReportChart"></canvas>
        </div>
    </div>

    {{-- Rankings --}}
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                    <i class="fas fa-folder text-xs"></i>
                </span>
                <h2 class="text-sm font-semibold text-slate-800">Posts por categoria</h2>
            </div>

            @forelse ($categories as $category)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="truncate font-semibold text-slate-700">{{ $category['name'] }}</span>
                        <span class="shrink-0 text-slate-500">
                            {{ number_format($category['posts'], 0, ',', '.') }} posts
                            <span class="text-slate-300">&middot;</span>
                            {{ number_format($category['views'], 0, ',', '.') }} views
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-teal-500" style="width: {{ $category['percent'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhum post encontrado no período.</p>
            @endforelse
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                    <i class="fas fa-user-pen text-xs"></i>
                </span>
                <h2 class="text-sm font-semibold text-slate-800">Posts por autor</h2>
            </div>

            @forelse ($authors as $author)
                <div class="mb-4 last:mb-0">
                    <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                        <span class="truncate font-semibold text-slate-700">{{ $author['name'] }}</span>
                        <span class="shrink-0 text-slate-500">
                            {{ number_format($author['posts'], 0, ',', '.') }} posts
                            <span class="text-slate-300">&middot;</span>
                            {{ number_format($author['views'], 0, ',', '.') }} views
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-indigo-500" style="width: {{ $author['percent'] }}%"></div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Nenhum post encontrado no período.</p>
            @endforelse
        </div>
    </div>

    {{-- Top posts --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                <i class="fas fa-trophy text-xs"></i>
            </span>
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Posts mais visualizados</h2>
                <p class="text-[11px] text-slate-400">Top 10 dentro dos filtros selecionados</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                        <th class="py-2 pr-4">Título</th>
                        <th class="py-2 pr-4">Tipo</th>
                        <th class="py-2 pr-4">Categoria</th>
                        <th class="py-2 pr-4">Autor</th>
                        <th class="py-2 pr-4 text-right">Views</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 text-right">Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topPosts as $post)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="max-w-[280px] py-3 pr-4">
                                <a
                                    href="{{ route('posts.edit', $post['id']) }}"
                                    class="line-clamp-2 font-semibold text-slate-700 transition hover:text-teal-700"
                                >{{ $post['title'] }}</a>
                            </td>
                            <td class="py-3 pr-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">
                                    {{ $post['type_label'] }}
                                </span>
                            </td>
                            <td class="py-3 pr-4 text-xs text-slate-500">{{ $post['category'] }}</td>
                            <td class="py-3 pr-4 text-xs text-slate-500">{{ $post['author'] }}</td>
                            <td class="py-3 pr-4 text-right font-semibold text-slate-700">
                                {{ number_format($post['views'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 pr-4">
                                @if ($post['status'])
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Publicado
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Rascunho
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap py-3 text-right text-xs text-slate-400">{{ $post['created_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">
                                Nenhum post encontrado para os filtros selecionados.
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
            function renderPostsReportChart(labels, data) {
                const canvas = document.getElementById('postsReportChart');

                if (!canvas || typeof Chart === 'undefined') {
                    return;
                }

                if (window.__postsReportChart instanceof Chart) {
                    window.__postsReportChart.destroy();
                }

                window.__postsReportChart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Posts',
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
                                        return ' ' + Number(context.parsed.y).toLocaleString('pt-BR') + ' posts';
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
                renderPostsReportChart(@json($labels), @json($data));

                if (window.__postsReportChartListener) {
                    return;
                }

                window.__postsReportChartListener = true;

                Livewire.on('updateChart', function (event) {
                    const payload = extractPayload(event);

                    if (Array.isArray(payload.labels) && Array.isArray(payload.data)) {
                        renderPostsReportChart(payload.labels, payload.data);
                    }
                });
            });
        })();
    </script>
@endpush
