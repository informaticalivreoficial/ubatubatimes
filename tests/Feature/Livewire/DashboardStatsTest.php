<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Reports\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Spatie\Analytics\Period;
use Spatie\Analytics\Facades\Analytics;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_exibe_totais_crescimento_trafego_cidades_e_engajamento(): void
    {
        Analytics::shouldReceive('get')->andReturnUsing(
            function (Period $period, array $metrics, array $dimensions = [], ...$options): Collection {
                if ($dimensions === []) {
                    $atual = $period->startDate->greaterThanOrEqualTo(now()->subDays(31));

                    return collect([$atual
                        ? [
                            'sessions' => '1200',
                            'totalUsers' => '900',
                            'newUsers' => '600',
                            'screenPageViews' => '4800',
                            'averageSessionDuration' => '95.5',
                            'engagementRate' => '0.65',
                        ]
                        : [
                            'sessions' => '1000',
                            'totalUsers' => '750',
                            'newUsers' => '500',
                            'screenPageViews' => '4000',
                            'averageSessionDuration' => '80',
                            'engagementRate' => '0.60',
                        ],
                    ]);
                }

                return match ($dimensions) {
                    ['yearMonth'] => collect([
                        ['yearMonth' => '202611', 'totalUsers' => '400', 'sessions' => '550'],
                        ['yearMonth' => '202612', 'totalUsers' => '500', 'sessions' => '650'],
                    ]),
                    ['deviceCategory'] => collect([
                        ['deviceCategory' => 'mobile', 'sessions' => '700'],
                        ['deviceCategory' => 'desktop', 'sessions' => '300'],
                    ]),
                    ['pageTitle'] => collect([
                        ['pageTitle' => 'Notícia A', 'screenPageViews' => '120'],
                        ['pageTitle' => 'Notícia B', 'screenPageViews' => '80'],
                    ]),
                    ['sessionDefaultChannelGroup'] => collect([
                        ['sessionDefaultChannelGroup' => 'Organic Search', 'sessions' => '900'],
                        ['sessionDefaultChannelGroup' => 'Direct', 'sessions' => '300'],
                    ]),
                    ['city'] => collect([
                        ['city' => 'Ubatuba', 'sessions' => '800'],
                        ['city' => '(not set)', 'sessions' => '200'],
                    ]),
                    default => collect(),
                };
            }
        );

        Livewire::test(DashboardStats::class)
            ->assertOk()
            ->assertSee('1.200')
            ->assertSee('900')
            ->assertSee('4.800')
            ->assertSee('1m 36s')
            ->assertSee('20,0%')
            ->assertSee('65,0%')
            ->assertSee('4,00')
            ->assertSet('channels.labels', collect(['Busca orgânica', 'Acesso direto']))
            ->assertSet('channels.values', collect([900, 300]))
            ->assertSee('Ubatuba')
            ->assertSee('Não informado')
            ->assertSee('Dados do Google Analytics, atualizados a cada 10 minutos.');
    }

    public function test_renderiza_com_dados_indisponiveis_quando_analytics_falha(): void
    {
        Analytics::shouldReceive('get')->andThrow(new \RuntimeException('GA fora do ar'));

        Livewire::test(DashboardStats::class)
            ->assertOk()
            ->assertSee('Dados indisponíveis no momento.')
            ->assertSee('Dados do Google Analytics indisponíveis no momento.');
    }
}
