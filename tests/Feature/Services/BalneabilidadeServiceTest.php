<?php

namespace Tests\Feature\Services;

use App\Services\BalneabilidadeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BalneabilidadeServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.cetesb.query_url' => 'https://arcgis.cetesb.test/query']);
        Cache::flush();
    }

    private function fakeFeatures(array $attributes): array
    {
        return [
            'features' => array_map(
                fn (array $item) => ['attributes' => $item],
                $attributes
            ),
        ];
    }

    public function test_resumo_conta_praias_proprias_e_improprias(): void
    {
        Http::fake([
            'arcgis.cetesb.test/*' => Http::response($this->fakeFeatures([
                ['praia' => 'PICINGUABA', 'municipio' => 'UBATUBA', 'classificacao_texto' => 'Própria', 'data_atual' => 1797528153427],
                ['praia' => 'DURA', 'municipio' => 'UBATUBA', 'classificacao_texto' => 'Imprópria', 'data_atual' => 1797528153427],
                ['praia' => 'PEREQUÊ-MIRIM', 'municipio' => 'UBATUBA', 'classificacao_texto' => 'Imprópria', 'data_atual' => 1797528153427],
                ['praia' => 'FÉLIX', 'municipio' => 'UBATUBA', 'classificacao_texto' => 'Própria', 'data_atual' => 1797528153427],
            ])),
        ]);

        $service = app(BalneabilidadeService::class);

        $this->assertSame(
            ['resultados' => 4, 'proprias' => 2, 'improprias' => 2],
            $service->getResumo('Ubatuba')
        );

        Http::assertSent(fn ($request) => $request['where'] === "UPPER(municipio) = 'UBATUBA'");
    }

    public function test_lanca_excecao_quando_cetesb_responde_erro_sem_features(): void
    {
        Http::fake([
            'arcgis.cetesb.test/*' => Http::response([
                'error' => ['code' => 499, 'message' => 'Token Required', 'details' => []],
            ]),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Não foi possível obter os dados de balneabilidade da CETESB.');

        app(BalneabilidadeService::class)->getFeatures('Ubatuba');
    }

    public function test_lanca_excecao_quando_cetesb_responde_status_de_erro(): void
    {
        Http::fake([
            'arcgis.cetesb.test/*' => Http::response('Service Unavailable', 503),
        ]);

        $this->expectException(\RuntimeException::class);

        app(BalneabilidadeService::class)->getFeatures('Ubatuba');
    }
}
