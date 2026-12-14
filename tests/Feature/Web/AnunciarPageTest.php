<?php

namespace Tests\Feature\Web;

use App\Models\Config;
use App\Models\Plan;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Spatie\Analytics\Facades\Analytics;
use Spatie\Analytics\Period;
use Tests\TestCase;

class AnunciarPageTest extends TestCase
{
    use RefreshDatabase;

    private function createConfig(): Config
    {
        return Config::create([
            'app_name' => 'Ubatuba Times',
            'init_date' => 2008,
            'domain' => 'https://ubatubatimes.com.br',
            'email' => 'comercial@ubatubatimes.com.br',
            'whatsapp' => '(12) 99999-0000',
            'instagram' => 'https://instagram.com/ubatubatimes',
            'facebook' => 'https://facebook.com/ubatubatimesoficial',
            'youtube' => 'https://youtube.com/@ubatubatimes',
            'twitter' => 'https://x.com/ubatubatimes',
        ]);
    }

    private function fakeAnalytics(): void
    {
        Analytics::shouldReceive('get')->andReturnUsing(
            function (Period $period, array $metrics, array $dimensions = [], ...$rest): Collection {
                if ($dimensions === []) {
                    $atual = $period->startDate->greaterThanOrEqualTo(now()->subDays(31));

                    return collect([$atual
                        ? [
                            'sessions' => '2000',
                            'totalUsers' => '1234',
                            'newUsers' => '800',
                            'screenPageViews' => '5678',
                            'averageSessionDuration' => '95',
                            'engagementRate' => '0.65',
                        ]
                        : [
                            'sessions' => '1500',
                            'totalUsers' => '1000',
                            'newUsers' => '600',
                            'screenPageViews' => '4000',
                            'averageSessionDuration' => '80',
                            'engagementRate' => '0.60',
                        ],
                    ]);
                }

                return match ($dimensions) {
                    ['yearMonth'] => collect([
                        ['yearMonth' => now()->format('Ym'), 'totalUsers' => '1234', 'screenPageViews' => '5678'],
                    ]),
                    ['city', 'country'] => collect([
                        ['city' => 'Sao Paulo', 'country' => 'Brazil', 'sessions' => '600'],
                        ['city' => 'Ubatuba', 'country' => 'Brazil', 'sessions' => '900'],
                        ['city' => 'Singapore', 'country' => 'Singapore', 'sessions' => '1200'],
                    ]),
                    ['deviceCategory'] => collect([
                        ['deviceCategory' => 'mobile', 'sessions' => '1400'],
                        ['deviceCategory' => 'desktop', 'sessions' => '600'],
                    ]),
                    ['pagePath'] => collect([
                        ['pagePath' => '/noticia/manchete-de-teste', 'screenPageViews' => '4321'],
                    ]),
                    default => collect(),
                };
            }
        );
    }

    public function test_pagina_anuncie_exibe_midia_kit_com_analytics_meta_e_formatos(): void
    {
        $this->createConfig();

        $this->fakeAnalytics();

        config([
            'services.meta.graph_version' => 'v23.0',
            'services.meta.access_token' => 'token-de-teste',
            'services.meta.instagram_user_id' => '123',
            'services.meta.facebook_page_id' => '456',
        ]);

        Http::fake([
            'graph.facebook.com/v23.0/123?*' => Http::response([
                'followers_count' => 15000,
                'media_count' => 900,
            ]),
            'graph.facebook.com/v23.0/456?*' => Http::response([
                'followers_count' => 9000,
                'fan_count' => 9200,
            ]),
            'graph.facebook.com/v23.0/123/insights?*metric=reach*' => Http::response([
                'data' => [[
                    'name' => 'reach',
                    'total_value' => ['value' => 2500],
                ]],
            ]),
            'graph.facebook.com/v23.0/123/insights?*metric=accounts_engaged*' => Http::response([
                'data' => [[
                    'name' => 'accounts_engaged',
                    'total_value' => ['value' => 840],
                ]],
            ]),
            'graph.facebook.com/v23.0/123/insights?*metric=views*' => Http::response([
                'data' => [[
                    'name' => 'views',
                    'total_value' => [
                        'value' => 7000,
                        'breakdowns' => [[
                            'dimension_keys' => ['media_product_type'],
                            'results' => [
                                ['dimension_values' => ['REELS'], 'value' => 5000],
                                ['dimension_values' => ['STORY'], 'value' => 2000],
                            ],
                        ]],
                    ],
                ]],
            ]),
        ]);

        Post::factory()->create([
            'type' => 'noticia',
            'status' => 1,
            'title' => 'Manchete de teste',
            'slug' => 'manchete-de-teste',
            'views' => 500,
            'publish_at' => null,
        ]);

        Plan::factory()->create([
            'name' => 'Banner Topo',
            'slug' => 'banner_teste',
            'width' => 728,
            'height' => 90,
            'description' => 'Destaque da home',
            'price' => 1200,
            'highlight' => true,
            'active' => true,
        ]);

        $response = $this->get('/anunciar');

        $response->assertOk()
            ->assertSee('Mídia kit')
            ->assertSee('Visitantes únicos')
            ->assertSee('1.234')
            ->assertSee('5.678')
            ->assertSee('Seguidores nas redes')
            ->assertSee('24 mil')
            ->assertSee('Ubatuba')
            ->assertSee('Sao Paulo')
            ->assertDontSee('Singapore')
            ->assertSee('Alcance nas redes')
            ->assertSee('2,5 mil')
            ->assertSee('Views em Reels')
            ->assertSee('Views em Stories')
            ->assertSee('Contas engajadas')
            ->assertSee('Manchete de teste')
            ->assertSee('Banner Topo')
            ->assertSee('Destaque da home')
            ->assertSee('R$ 1.200')
            ->assertSee('Matéria patrocinada');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com/v23.0/123'));
    }

    public function test_instagram_id_invalido_e_resolvido_pela_pagina(): void
    {
        $this->createConfig();

        $this->fakeAnalytics();

        config([
            'services.meta.graph_version' => 'v23.0',
            'services.meta.access_token' => 'token-de-teste',
            'services.meta.instagram_user_id' => '999',
            'services.meta.facebook_page_id' => '456',
        ]);

        Http::fake([
            'graph.facebook.com/v23.0/999?*' => Http::response([
                'error' => ['message' => '(#100) Tried accessing nonexisting field (followers_count)'],
            ], 400),
            'graph.facebook.com/v23.0/456?*' => Http::response([
                'followers_count' => 211,
                'fan_count' => 211,
                'instagram_business_account' => [
                    'id' => '17841403268748115',
                    'username' => 'ubatubatimes',
                    'followers_count' => 118,
                    'media_count' => 2390,
                ],
            ]),
            'graph.facebook.com/v23.0/17841403268748115/insights?*' => Http::response([
                'data' => [],
            ]),
            'graph.facebook.com/v23.0/17841403268748115/media?*' => Http::response([
                'data' => [],
            ]),
        ]);

        $this->get('/anunciar')->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/17841403268748115/insights'));
    }

    public function test_pagina_anuncie_nao_quebra_quando_analytics_e_meta_estao_indisponiveis(): void
    {
        $this->createConfig();

        Analytics::shouldReceive('get')->andThrow(new \RuntimeException('GA fora do ar'));

        config([
            'services.meta.access_token' => null,
            'services.meta.instagram_user_id' => null,
            'services.meta.facebook_page_id' => null,
        ]);

        Http::fake([
            'economia.awesomeapi.com.br/*' => Http::response([
                ['name' => 'USD/BRL', 'ask' => '5.10', 'pctChange' => '0.5'],
            ]),
        ]);

        Plan::factory()->create([
            'name' => 'Banner Lateral',
            'slug' => 'banner_teste_2',
            'width' => 300,
            'height' => 250,
            'price' => 450,
            'active' => true,
        ]);

        $response = $this->get('/anunciar');

        $response->assertOk()
            ->assertSee('Anuncie no')
            ->assertSee('Formatos e valores')
            ->assertSee('Banner Lateral')
            ->assertSee('R$ 450')
            ->assertSee('Peça uma proposta personalizada');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com'));
    }
}
