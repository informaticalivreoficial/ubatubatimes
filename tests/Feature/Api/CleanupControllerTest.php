<?php

namespace Tests\Feature\Api;

use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupControllerTest extends TestCase
{
    use RefreshDatabase;

    private Post $post;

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

        $autor = User::create([
            'name' => 'Redação Ubatuba',
            'email' => 'redacao@ubatubatimes.test',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $categoria = CatPost::create([
            'title' => 'Notícias',
            'type' => 'noticia',
            'status' => 1,
        ]);

        $this->post = Post::create([
            'autor' => $autor->id,
            'category' => $categoria->id,
            'type' => 'noticia',
            'title' => 'Notícia com card para limpar',
            'content' => '<p>Conteúdo de teste.</p>',
            'status' => 1,
        ]);
    }

    private function token(): string
    {
        return 'Bearer ' . env('API_TOKEN');
    }

    public function test_remove_apenas_o_card_da_noticia_informada(): void
    {
        $cardDoPost       = 'cards/noticia-' . $this->post->id . '-20261213080000-abc123.jpg';
        $outroCardDoPost  = 'cards/noticia-' . $this->post->id . '-20261213081000-def456.jpg';
        $cardDeOutraNoticia = 'cards/noticia-999-20261213082000-ghi789.jpg';

        Storage::disk()->put($cardDoPost, 'card');
        Storage::disk()->put($outroCardDoPost, 'card');
        Storage::disk()->put($cardDeOutraNoticia, 'card');

        $response = $this->withHeader('Authorization', $this->token())
            ->postJson('/api/cards/clean', ['post' => $this->post->id]);

        $response->assertOk()
            ->assertJson(['success' => true, 'removed' => 2]);

        $this->assertFalse(Storage::disk()->exists($cardDoPost));
        $this->assertFalse(Storage::disk()->exists($outroCardDoPost));
        $this->assertTrue(Storage::disk()->exists($cardDeOutraNoticia));
    }

    public function test_exige_token_de_api(): void
    {
        Storage::disk()->put('cards/noticia-' . $this->post->id . '-a.jpg', 'card');

        $this->postJson('/api/cards/clean', ['post' => $this->post->id])
            ->assertUnauthorized();

        $this->assertTrue(Storage::disk()->exists('cards/noticia-' . $this->post->id . '-a.jpg'));
    }

    public function test_valida_se_a_noticia_existe(): void
    {
        $this->withHeader('Authorization', $this->token())
            ->postJson('/api/cards/clean', ['post' => 123456])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['post']);
    }

    public function test_limpa_apenas_os_cards_de_balneabilidade(): void
    {
        Storage::disk()->put('cards/noticia-999-20261213082000-ghi789.jpg', 'card');
        Storage::disk()->put('balneabilidade/11111111-1111-1111-1111-111111111111.png', 'card');
        Storage::disk()->put('balneabilidade/22222222-2222-2222-2222-222222222222.png', 'card');

        $response = $this->withHeader('Authorization', $this->token())
            ->postJson('/api/cleanup', ['type' => 'balneabilidade']);

        $response->assertOk()
            ->assertJson(['success' => true, 'removed' => 2]);

        $this->assertTrue(Storage::disk()->exists('cards/noticia-999-20261213082000-ghi789.jpg'));
        $this->assertEmpty(Storage::disk()->files('balneabilidade'));
    }
}
