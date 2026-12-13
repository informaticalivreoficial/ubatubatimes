<div>
    @php
        $formatDuration = static function (int $seconds): string {
            return sprintf('%dm %02ds', intdiv($seconds, 60), $seconds % 60);
        };

        $growthText = static function (?float $growth): ?string {
            if ($growth === null) {
                return null;
            }

            return '<i class="fas fa-arrow-'.($growth >= 0 ? 'up' : 'down').'"></i> '
                .number_format(abs($growth), 1, ',', '.').'%';
        };
    @endphp

    {{-- Resumo dos últimos 30 dias --}}
    <div class="row mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ number_format($overview['sessions'], 0, ',', '.') }}</h3>
                    <p>
                        Sessões (30 dias)
                        @if($text = $growthText($overview['growth']['sessions']))
                            <small class="d-block" style="color: rgba(255, 255, 255, .85);">
                                {!! $text !!} vs. 30 dias anteriores
                            </small>
                        @endif
                    </p>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ number_format($overview['users'], 0, ',', '.') }}</h3>
                    <p>
                        Usuários (30 dias)
                        @if($text = $growthText($overview['growth']['users']))
                            <small class="d-block" style="color: rgba(255, 255, 255, .85);">
                                {!! $text !!} vs. 30 dias anteriores
                            </small>
                        @endif
                    </p>
                </div>
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ number_format($overview['pageViews'], 0, ',', '.') }}</h3>
                    <p>
                        Visualizações (30 dias)
                        @if($text = $growthText($overview['growth']['pageViews']))
                            <small class="d-block" style="color: rgba(255, 255, 255, .85);">
                                {!! $text !!} vs. 30 dias anteriores
                            </small>
                        @endif
                    </p>
                </div>
                <div class="icon">
                    <i class="fas fa-eye"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3>{{ $formatDuration((int) $overview['avgDuration']) }}</h3>
                    <p>Tempo médio de sessão (30 dias)</p>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Gráficos de 6 meses --}}
    <div class="row">
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Visitas/Últimos 6 meses</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        <button type="button" class="btn btn-tool" data-card-widget="remove"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart">
                        <canvas id="barChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                    </div>
                </div>
            </div>
        </section>
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Dispositivos/Últimos 6 meses</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        <button type="button" class="btn btn-tool" data-card-widget="remove"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="donutChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
            </div>
        </section>
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Páginas Mais Acessadas</h3>
                </div>
                <div class="card-body">
                    <canvas id="pagesChart" style="min-height: 250px;"></canvas>
                </div>
            </div>
        </section>

        {{-- Origem do tráfego --}}
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Origem do Tráfego/Últimos 30 dias</h3>
                </div>
                <div class="card-body">
                    @if(empty($channels['values']))
                        <p class="text-muted mb-0">Dados indisponíveis no momento.</p>
                    @else
                        <canvas id="channelsChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                    @endif
                </div>
            </div>
        </section>

        {{-- Cidades --}}
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Cidades/Últimos 30 dias</h3>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($cities as $city)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span class="text-truncate">{{ $city['city'] }}</span>
                                    <strong class="ml-2">{{ number_format($city['sessions'], 0, ',', '.') }}</strong>
                                </div>
                                <div class="progress progress-xs mt-1">
                                    <div class="progress-bar bg-info" style="width: {{ $city['percent'] }}%"></div>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Dados indisponíveis no momento.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>

        {{-- Engajamento --}}
        <section class="col-lg-6 connectedSortable">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Engajamento/Últimos 30 dias</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr>
                                <td>Taxa de engajamento</td>
                                <td class="text-right font-weight-bold">
                                    {{ number_format($overview['engagementRate'], 1, ',', '.') }}%
                                </td>
                            </tr>
                            <tr>
                                <td>Páginas por sessão</td>
                                <td class="text-right font-weight-bold">
                                    {{ number_format($overview['pagesPerSession'], 2, ',', '.') }}
                                </td>
                            </tr>
                            <tr>
                                <td>Novos usuários</td>
                                <td class="text-right font-weight-bold">
                                    {{ number_format($overview['newUsers'], 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr>
                                <td>Duração média da sessão</td>
                                <td class="text-right font-weight-bold">
                                    {{ $formatDuration((int) $overview['avgDuration']) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-muted small">
                    {{ $overview['available'] ? 'Dados do Google Analytics, atualizados a cada 10 minutos.' : 'Dados do Google Analytics indisponíveis no momento.' }}
                </div>
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

document.addEventListener('livewire:navigated', () => {

    // ------------------- LINE CHART ---------------------
    const bar = document.getElementById('barChart');

    if (bar) {
        new Chart(bar, {
            type: 'line',
            data: {
                labels: @json($barChartData['labels']),
                datasets: [
                    {
                        label: "Visitas",
                        data: @json($barChartData['sessions']),
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: "Usuários",
                        data: @json($barChartData['users']),
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // ------------------- DONUT ---------------------
    const donut = document.getElementById('donutChart');

    if (donut) {
        const rawValues = @json($donutChartData['values']).map(v => Number(v));
        const total = rawValues.reduce((a, b) => a + b, 0);

        new Chart(donut, {
            type: 'doughnut',
            data: {
                labels: @json($donutChartData['labels']),
                datasets: [{ data: rawValues }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "65%",
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let value = context.raw;
                                let percent = total ? ((value / total) * 100).toFixed(1) : 0;

                                return context.label + ': ' +
                                    new Intl.NumberFormat('pt-BR').format(value) +
                                    ' (' + percent + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ------------------- ORIGEM DO TRÁFEGO ---------------------
    const channels = document.getElementById('channelsChart');

    if (channels) {
        const rawValues = @json($channels['values']).map(v => Number(v));
        const total = rawValues.reduce((a, b) => a + b, 0);

        new Chart(channels, {
            type: 'doughnut',
            data: {
                labels: @json($channels['labels']),
                datasets: [{ data: rawValues }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "65%",
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let value = context.raw;
                                let percent = total ? ((value / total) * 100).toFixed(1) : 0;

                                return context.label + ': ' +
                                    new Intl.NumberFormat('pt-BR').format(value) +
                                    ' (' + percent + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ------------------- TOP PAGES ---------------------
    const pages = document.getElementById('pagesChart');

    if (pages) {
        new Chart(pages, {
            type: 'bar',
            data: {
                labels: @json($topPagesChart['labels']),
                datasets: [{
                    label: 'Visualizações',
                    data: @json($topPagesChart['values']),
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

});

</script>
@endpush
