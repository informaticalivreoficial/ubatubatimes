<?php

namespace Tests\Feature\Web;

use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RssFeedTest extends TestCase
{
    use RefreshDatabase;

    private User $autor;

    private CatPost $categoriaNoticia;

    private CatPost $categoriaArtigo;

    private CatPost $categoriaPagina;

    /**
     * Isola este teste em um banco SQLite em memória, sem depender do MySQL
     * do projeto nem alterar o phpunit.xml global.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'sqlite');
        $this->app['config']->set('database.connections.sqlite.database', ':memory:');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->autor = User::create([
            'name' => 'Redação Ubatuba',
            'email' => 'redacao@ubatubatimes.test',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $this->categoriaNoticia = CatPost::create([
            'title' => 'Notícias',
            'type' => 'noticia',
            'status' => 1,
        ]);

        $this->categoriaArtigo = CatPost::create([
            'title' => 'Artigos',
            'type' => 'artigo',
            'status' => 1,
        ]);

        $this->categoriaPagina = CatPost::create([
            'title' => 'Páginas',
            'type' => 'pagina',
            'status' => 1,
        ]);
    }

    private function criarPost(array $attributes = []): Post
    {
        return Post::create(array_merge([
            'autor' => $this->autor->id,
            'category' => $this->categoriaNoticia->id,
            'type' => 'noticia',
            'title' => 'Notícia de teste',
            'content' => '<p>Conteúdo de teste para o feed.</p>',
            'status' => 1,
        ], $attributes));
    }

    public function test_feed_retorna_rss_com_publicacoes_recentes(): void
    {
        $noticia = $this->criarPost([
            'title' => 'Notícia publicada',
        ]);

        $artigo = $this->criarPost([
            'type' => 'artigo',
            'title' => 'Artigo publicado',
            'category' => $this->categoriaArtigo->id,
        ]);

        $response = $this->get('/feed');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

        $body = $response->getContent();

        // A declaração XML deve ser o primeiro byte do documento (sem BOM/espaços antes).
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $body);
        $this->assertSame(1, substr_count($body, '<?xml'));

        $this->assertNotFalse(
            simplexml_load_string($body),
            'O feed deve ser um XML válido.'
        );
        $response->assertSee($noticia->title, false);
        $response->assertSee($artigo->title, false);
        $response->assertSee(route('web.noticia', ['slug' => $noticia->slug]), false);
    }

    public function test_feed_lista_publicacoes_antigas_e_nao_apenas_do_dia(): void
    {
        $noticia = $this->criarPost([
            'title' => 'Notícia antiga',
        ]);

        // Simula publicação de vários dias atrás (o feed antigo filtrava por hoje).
        $noticia->forceFill(['created_at' => now()->subDays(10)])->save();

        $response = $this->get('/feed');

        $response->assertOk();
        $response->assertSee('Notícia antiga', false);
    }

    public function test_feed_ignora_publicacoes_inativas_e_paginas(): void
    {
        $this->criarPost([
            'title' => 'Notícia despublicada',
            'status' => 0,
        ]);

        $this->criarPost([
            'type' => 'pagina',
            'title' => 'Página institucional',
            'category' => $this->categoriaPagina->id,
        ]);

        $response = $this->get('/feed');

        $response->assertOk();
        $response->assertDontSee('Notícia despublicada', false);
        $response->assertDontSee('Página institucional', false);
    }
}
