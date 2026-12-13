<?php

namespace Tests\Feature\Console;

use App\Jobs\PostNoticiaInstagramJob;
use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PostNoticiasCardsCommandTest extends TestCase
{
    use RefreshDatabase;

    private User $autor;

    private CatPost $categoria;

    protected function setUp(): void
    {
        parent::setUp();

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
            'title' => 'Notícia de teste',
            'content' => '<p>Conteúdo de teste.</p>',
            'status' => 1,
        ], $attributes));
    }

    public function test_envia_apenas_noticias_pendentes_dentro_da_janela_e_do_limite(): void
    {
        Bus::fake();

        $pendenteA = $this->criarPost(['title' => 'Pendente A']);
        $pendenteA->forceFill(['created_at' => now()->subMinutes(3)])->save();

        $pendenteB = $this->criarPost(['title' => 'Pendente B']);
        $pendenteB->forceFill(['created_at' => now()->subMinutes(2)])->save();

        $pendenteC = $this->criarPost(['title' => 'Pendente C']);
        $pendenteC->forceFill(['created_at' => now()->subMinute()])->save();

        $antiga = $this->criarPost(['title' => 'Antiga']);
        $antiga->forceFill(['created_at' => now()->subDays(10)])->save();

        $jaPublicada = $this->criarPost(['title' => 'Já publicada']);
        $jaPublicada->forceFill(['instagram_posted_at' => now()])->save();

        $inativa = $this->criarPost(['title' => 'Inativa', 'status' => 0]);

        $artigo = $this->criarPost(['title' => 'Artigo', 'type' => 'artigo']);

        $this->artisan('noticias:postar-cards', ['--limit' => 2, '--days' => 2])
            ->assertSuccessful();

        Bus::assertDispatchedTimes(PostNoticiaInstagramJob::class, 2);
        Bus::assertDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $pendenteA->id);
        Bus::assertDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $pendenteB->id);
        Bus::assertNotDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $pendenteC->id);
        Bus::assertNotDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $antiga->id);
        Bus::assertNotDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $jaPublicada->id);
        Bus::assertNotDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $inativa->id);
        Bus::assertNotDispatched(fn (PostNoticiaInstagramJob $job) => $job->postId === $artigo->id);
    }

    public function test_nao_dispara_nada_quando_nao_ha_pendencias(): void
    {
        Bus::fake();

        $this->artisan('noticias:postar-cards')->assertSuccessful();

        Bus::assertNothingDispatched();
    }
}
