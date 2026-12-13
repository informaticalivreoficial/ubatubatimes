<?php

namespace Tests\Feature\Services;

use App\Models\CatPost;
use App\Models\Config;
use App\Models\Post;
use App\Models\PostGb;
use App\Models\User;
use App\Services\GerarNoticiaCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class GerarNoticiaCardServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $autor;

    private CatPost $categoria;

    /**
     * Isola este teste em um banco SQLite em memória, sem alterar o phpunit.xml.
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

        Storage::fake('public');
        $this->app['config']->set('filesystems.default', 'public');

        $this->autor = User::create([
            'name' => 'Redação Ubatuba',
            'email' => 'redacao@ubatubatimes.test',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $this->categoria = CatPost::create([
            'title' => 'Notícias',
            'type' => 'noticia',
            'status' => 1,
        ]);
    }

    private function criarPost(array $attributes = []): Post
    {
        return Post::create(array_merge([
            'autor' => $this->autor->id,
            'category' => $this->categoria->id,
            'type' => 'noticia',
            'title' => 'Notícia de teste com título curto',
            'content' => '<p>Conteúdo de teste.</p>',
            'status' => 1,
        ], $attributes));
    }

    private function criarCapa(Post $post): PostGb
    {
        $image = (new ImageManager(new Driver()))->create(1200, 800)->fill('#123456');
        $path  = 'posts/noticia/' . $post->id . '/capa.webp';

        Storage::disk()->put($path, (string) $image->toWebp(85));

        return PostGb::create([
            'post'  => $post->id,
            'cover' => true,
            'path'  => $path,
        ]);
    }

    public function test_gera_card_quadrado_com_a_capa_da_noticia(): void
    {
        $post = $this->criarPost();
        $this->criarCapa($post);

        $result = app(GerarNoticiaCardService::class)->handle($post);

        $this->assertFileExists($result['path']);
        $this->assertStringContainsString('/storage/cards/', $result['url']);

        $image = (new ImageManager(new Driver()))->read($result['path']);

        $this->assertSame(1080, $image->width());
        $this->assertSame(1080, $image->height());
    }

    public function test_gera_card_com_fundo_da_marca_quando_nao_ha_capa(): void
    {
        $post = $this->criarPost(['title' => 'Notícia sem imagem de capa']);

        $result = app(GerarNoticiaCardService::class)->handle($post);

        $this->assertFileExists($result['path']);

        $image = (new ImageManager(new Driver()))->read($result['path']);

        $this->assertSame(1080, $image->width());
        $this->assertSame(1080, $image->height());
    }

    public function test_usa_a_logomarca_no_lugar_do_nome_do_site(): void
    {
        $logo = (new ImageManager(new Driver()))->create(100, 50)->fill('#ff00ff');
        Storage::disk()->put('config/logo.png', (string) $logo->toPng());

        Config::create([
            'app_name' => 'Ubatuba Times',
            'logo'     => 'config/logo.png',
        ]);

        $post = $this->criarPost(['title' => 'Notícia com logomarca']);

        $result = app(GerarNoticiaCardService::class)->handle($post);
        $image  = (new ImageManager(new Driver()))->read($result['path']);

        // Centro da logomarca (logo 100x50 -> 128x64 em x=64, y=20).
        $centro = $image->pickColor(128, 52)->toArray();
        $this->assertGreaterThan(200, $centro[0]);
        $this->assertLessThan(80, $centro[1]);
        $this->assertGreaterThan(200, $centro[2]);

        // Selo branco atrás da logomarca.
        $selo = $image->pickColor(200, 90)->toArray();
        $this->assertGreaterThan(220, min($selo[0], $selo[1], $selo[2]));
    }

    public function test_mantem_o_nome_do_site_quando_nao_ha_logomarca(): void
    {
        Config::create(['app_name' => 'Ubatuba Times']);

        $post = $this->criarPost();

        $result = app(GerarNoticiaCardService::class)->handle($post);
        $image  = (new ImageManager(new Driver()))->read($result['path']);

        // Sem selo branco: a faixa de marca segue escura no canto direito.
        $faixa = $image->pickColor(200, 90)->toArray();
        $this->assertLessThan(120, max($faixa[0], $faixa[1], $faixa[2]));
    }
}
