<?php

namespace Tests\Feature\Jobs;

use App\Jobs\PostNoticiaInstagramJob;
use App\Models\CatPost;
use App\Models\Post;
use App\Models\PostGb;
use App\Models\User;
use App\Services\GerarNoticiaCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Tests\TestCase;

class PostNoticiaInstagramJobTest extends TestCase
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
        $this->app['config']->set('services.make.news_webhook', 'https://hook.test/noticias');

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
            'title' => 'Prefeitura anuncia obras na orla',
            'content' => '<p>Conteúdo de teste.</p>',
            'status' => 1,
        ], $attributes));
    }

    private function criarCapa(Post $post): void
    {
        $image = (new ImageManager(new Driver()))->create(1200, 800)->fill('#123456');
        $path  = 'posts/noticia/' . $post->id . '/capa.webp';

        Storage::disk()->put($path, (string) $image->toWebp(85));

        PostGb::create([
            'post'  => $post->id,
            'cover' => true,
            'path'  => $path,
        ]);
    }

    public function test_envia_card_da_noticia_para_o_webhook_do_make(): void
    {
        Http::fake();

        $post = $this->criarPost();
        $this->criarCapa($post);

        (new PostNoticiaInstagramJob($post->id))->handle(app(GerarNoticiaCardService::class));

        Http::assertSent(function ($request) use ($post) {
            $image = (string) $request['image'];

            return $request->url() === 'https://hook.test/noticias'
                && str_contains($image, '/storage/cards/')
                && str_starts_with($image, 'http')
                && $request['image_url'] === $image
                && $request['title'] === $post->title
                && $request['url'] === route('web.noticia', ['slug' => $post->slug])
                && $request['post_id'] === $post->id
                && $request['delete_url'] === url('/api/cards/clean')
                && str_contains((string) $request['caption'], $post->title);
        });

        $this->assertNotNull($post->fresh()->instagram_posted_at);
    }

    public function test_nao_envia_a_mesma_noticia_duas_vezes(): void
    {
        Http::fake();

        $post = $this->criarPost();
        $this->criarCapa($post);

        $job = new PostNoticiaInstagramJob($post->id);

        $job->handle(app(GerarNoticiaCardService::class));
        $job->handle(app(GerarNoticiaCardService::class));

        Http::assertSentCount(1);
    }

    public function test_nao_envia_quando_o_webhook_nao_esta_configurado(): void
    {
        Http::fake();

        $this->app['config']->set('services.make.news_webhook', '');

        $post = $this->criarPost();
        $this->criarCapa($post);

        (new PostNoticiaInstagramJob($post->id))->handle(app(GerarNoticiaCardService::class));

        Http::assertNothingSent();
        $this->assertNull($post->fresh()->instagram_posted_at);
    }

    public function test_nao_envia_quando_o_card_fica_sem_url(): void
    {
        Http::fake();

        $post = $this->criarPost();

        $cards = \Mockery::mock(GerarNoticiaCardService::class);
        $cards->shouldReceive('handle')
            ->once()
            ->andReturn(['path' => 'cards/sem-url.jpg', 'url' => '']);

        (new PostNoticiaInstagramJob($post->id))->handle($cards);

        Http::assertNothingSent();
        $this->assertNull($post->fresh()->instagram_posted_at);
    }
}
