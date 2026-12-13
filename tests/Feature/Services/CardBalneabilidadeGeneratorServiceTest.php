<?php

namespace Tests\Feature\Services;

use App\Services\CardBalneabilidadeGeneratorService;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class CardBalneabilidadeGeneratorServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.default' => 'local']);
        Storage::fake('local');
    }

    public function test_gera_card_usando_template_do_disco_quando_nao_existe_arquivo_local(): void
    {
        $template = ImageManager::gd()->create(600, 600)->fill('#ffffff')->toPng();
        Storage::disk('local')->put('templates/card-teste.png', $template);

        $url = app(CardBalneabilidadeGeneratorService::class)->make([
            'resultados' => '10',
            'proprias' => '8',
            'improprias' => '2',
            'message' => 'Praias de teste impróprias.',
            'ultima_atualizacao' => '11/12/2026',
        ], 'card-teste.png');

        $this->assertStringContainsString('balneabilidade/', $url);
        $this->assertCount(1, Storage::disk('local')->files('balneabilidade'));
    }

    public function test_lanca_excecao_quando_o_template_nao_existe(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Template não encontrado');

        app(CardBalneabilidadeGeneratorService::class)->make([], 'template-inexistente.png');
    }
}
