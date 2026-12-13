<?php

namespace Tests\Feature\Console;

use App\Services\GerarBoletimCardService;
use App\Services\OndasService;
use App\Services\PrevisaoTempoService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PostBoletimDiarioTest extends TestCase
{
    public function test_envia_o_boletim_com_type_e_delete_url_para_o_make(): void
    {
        Http::fake();

        $this->app['config']->set('services.make.webhook', 'https://hook.test/boletim');

        $this->mock(OndasService::class, function ($mock) {
            $mock->shouldReceive('get')->once()->andReturn([
                'resumo' => [
                    'geral' => 'Ondas de 1m',
                    'manha' => 'Ondas de 1m pela manhã',
                    'tarde' => 'Ondas de 1,5m à tarde',
                ],
            ]);
        });

        $this->mock(PrevisaoTempoService::class, function ($mock) {
            $mock->shouldReceive('getBoletim')->once()->andReturn(['manha' => 'sol']);
        });

        $this->mock(GerarBoletimCardService::class, function ($mock) {
            $mock->shouldReceive('handle')->once()->andReturn([
                'path' => '/tmp/boletim.jpg',
                'url'  => 'https://cdn.test/boletins/boletim.jpg',
            ]);
        });

        $this->artisan('boletim:postar')->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://hook.test/boletim'
                && $request['image'] === 'https://cdn.test/boletins/boletim.jpg'
                && $request['image_url'] === $request['image']
                && $request['type'] === 'boletim'
                && $request['delete_url'] === url('/api/cleanup')
                && str_contains((string) $request['caption'], 'Boletim das Ondas');
        });
    }
}
