<?php

namespace App\Livewire\Dashboard\Reports;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;
use Analytics;

class DashboardStats extends Component
{
    /**
     * Minutos de cache das consultas ao Google Analytics, para o painel não
     * gastar cota nem ficar lento a cada carregamento.
     */
    private const CACHE_MINUTES = 10;

    /**
     * Nomes amigáveis dos canais de aquisição do GA4.
     *
     * @var array<string, string>
     */
    private const CHANNEL_LABELS = [
        'Organic Search' => 'Busca orgânica',
        'Organic Social' => 'Redes sociais',
        'Organic Video' => 'Vídeo orgânico',
        'Organic Shopping' => 'Compras orgânicas',
        'Paid Search' => 'Busca paga',
        'Paid Social' => 'Redes sociais pagas',
        'Paid Video' => 'Vídeo pago',
        'Paid Shopping' => 'Compras pagas',
        'Direct' => 'Acesso direto',
        'Referral' => 'Indicação',
        'Email' => 'E-mail',
        'Display' => 'Display',
        'Affiliates' => 'Afiliados',
        'Audio' => 'Áudio',
        'SMS' => 'SMS',
        'Mobile Push Notifications' => 'Notificações push',
        'Unassigned' => 'Não atribuído',
    ];

    public array $barChartData = ['labels' => [], 'users' => [], 'sessions' => []];

    public array $donutChartData = ['labels' => [], 'values' => []];

    public array $topPagesChart = ['labels' => [], 'values' => []];

    public array $overview = [];

    public array $channels = ['labels' => [], 'values' => []];

    public array $cities = [];

    public function mount(): void
    {
        $this->overview = [
            'available' => false,
            'sessions' => 0,
            'users' => 0,
            'newUsers' => 0,
            'pageViews' => 0,
            'avgDuration' => 0,
            'engagementRate' => 0.0,
            'pagesPerSession' => 0.0,
            'growth' => ['sessions' => null, 'users' => null, 'pageViews' => null],
        ];

        $this->loadCharts();
        $this->loadOverview();
        $this->loadTrafficSources();
    }

    public function render()
    {
        return view('livewire.dashboard.reports.dashboard-stats');
    }

    /**
     * Gráficos já existentes no painel: visitas/usuários em 6 meses,
     * dispositivos em 6 meses e páginas mais acessadas em 1 mês.
     */
    private function loadCharts(): void
    {
        try {
            $topPages = collect($this->remember(
                'top_pages',
                fn () => Analytics::get(
                    Period::months(1),
                    metrics: ['screenPageViews'],
                    dimensions: ['pageTitle'],
                    maxResults: 25,
                    orderBy: [OrderBy::metric('screenPageViews', true)],
                )
            ))
                ->sortByDesc('screenPageViews')
                ->take(5);

            $this->topPagesChart = [
                'labels' => $topPages
                    ->pluck('pageTitle')
                    ->map(fn ($title) => \Illuminate\Support\Str::limit((string) $title, 40)),
                'values' => $topPages
                    ->pluck('screenPageViews')
                    ->map(fn ($views) => (int) $views),
            ];

            $analyticsData = $this->remember('six_months', fn () => Analytics::get(
                Period::months(6),
                metrics: ['totalUsers', 'sessions'],
                dimensions: ['yearMonth'],
            ));

            $sorted = collect($analyticsData)->sortBy('yearMonth');

            $labels = [];
            $users = [];
            $sessions = [];

            foreach ($sorted as $row) {
                if (! isset($row['yearMonth'])) {
                    continue;
                }

                $date = Carbon::createFromFormat('Ym', $row['yearMonth']);

                $labels[] = $date->translatedFormat('M/Y');
                $users[] = (int) $row['totalUsers'];
                $sessions[] = (int) $row['sessions'];
            }

            $this->barChartData = compact('labels', 'users', 'sessions');

            $devices = collect($this->remember('devices', fn () => Analytics::get(
                Period::months(6),
                metrics: ['sessions'],
                dimensions: ['deviceCategory'],
            )))->sortByDesc('sessions');

            $this->donutChartData = [
                'labels' => $devices->pluck('deviceCategory'),
                'values' => $devices->pluck('sessions')->map(fn ($value) => (int) $value),
            ];
        } catch (\Throwable $e) {
            Log::warning('Falha ao carregar gráficos do Google Analytics no painel: '.$e->getMessage());
        }
    }

    /**
     * Números dos últimos 30 dias comparados com os 30 dias anteriores.
     */
    private function loadOverview(): void
    {
        try {
            $current = $this->remember('totals_30', fn () => $this->totals(Period::days(30)));

            $previous = $this->remember(
                'totals_previous_30',
                fn () => $this->totals(Period::create(now()->subDays(60), now()->subDays(30)))
            );

            $this->overview = [
                'available' => true,
                'sessions' => $current['sessions'],
                'users' => $current['users'],
                'newUsers' => $current['newUsers'],
                'pageViews' => $current['pageViews'],
                'avgDuration' => (int) round($current['avgDuration']),
                'engagementRate' => round($current['engagementRate'] * 100, 1),
                'pagesPerSession' => $current['sessions'] > 0
                    ? round($current['pageViews'] / $current['sessions'], 2)
                    : 0.0,
                'growth' => [
                    'sessions' => $this->growth($current['sessions'], $previous['sessions']),
                    'users' => $this->growth($current['users'], $previous['users']),
                    'pageViews' => $this->growth($current['pageViews'], $previous['pageViews']),
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('Falha ao carregar totais do Google Analytics no painel: '.$e->getMessage());
        }
    }

    /**
     * Origem do tráfego e cidades dos últimos 30 dias.
     */
    private function loadTrafficSources(): void
    {
        try {
            $channels = collect($this->remember('channels_30', fn () => Analytics::get(
                Period::days(30),
                metrics: ['sessions'],
                dimensions: ['sessionDefaultChannelGroup'],
                maxResults: 15,
                orderBy: [OrderBy::metric('sessions', true)],
            )))
                ->sortByDesc('sessions')
                ->take(6);

            $this->channels = [
                'labels' => $channels
                    ->pluck('sessionDefaultChannelGroup')
                    ->map(fn ($channel) => self::CHANNEL_LABELS[$channel] ?? ($channel ?: 'Não atribuído')),
                'values' => $channels
                    ->pluck('sessions')
                    ->map(fn ($value) => (int) $value),
            ];

            $cities = collect($this->remember('cities_30', fn () => Analytics::get(
                Period::days(30),
                metrics: ['sessions'],
                dimensions: ['city'],
                maxResults: 25,
                orderBy: [OrderBy::metric('sessions', true)],
            )))
                ->sortByDesc('sessions')
                ->take(6)
                ->values();

            $max = (int) $cities->max(fn ($row) => (int) ($row['sessions'] ?? 0));

            $this->cities = $cities->map(function (array $row) use ($max): array {
                $sessions = (int) ($row['sessions'] ?? 0);
                $city = trim((string) ($row['city'] ?? ''));

                return [
                    'city' => ($city === '' || $city === '(not set)') ? 'Não informado' : $city,
                    'sessions' => $sessions,
                    'percent' => $max > 0 ? (int) round(($sessions / $max) * 100) : 0,
                ];
            })->all();
        } catch (\Throwable $e) {
            Log::warning('Falha ao carregar origens de tráfego do Google Analytics no painel: '.$e->getMessage());
        }
    }

    /**
     * @return array{sessions: int, users: int, newUsers: int, pageViews: int, avgDuration: float, engagementRate: float}
     */
    private function totals(Period $period): array
    {
        $row = Analytics::get($period, [
            'sessions',
            'totalUsers',
            'newUsers',
            'screenPageViews',
            'averageSessionDuration',
            'engagementRate',
        ])->first() ?? [];

        return [
            'sessions' => (int) ($row['sessions'] ?? 0),
            'users' => (int) ($row['totalUsers'] ?? 0),
            'newUsers' => (int) ($row['newUsers'] ?? 0),
            'pageViews' => (int) ($row['screenPageViews'] ?? 0),
            'avgDuration' => (float) ($row['averageSessionDuration'] ?? 0),
            'engagementRate' => (float) ($row['engagementRate'] ?? 0),
        ];
    }

    private function growth(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * Cacheia cada bloco de consultas separadamente para que uma falha não
     * descarte os demais dados.
     */
    private function remember(string $key, \Closure $callback): mixed
    {
        return cache()->remember(
            'dashboard_statistics_'.$key,
            now()->addMinutes(self::CACHE_MINUTES),
            $callback
        );
    }
}
