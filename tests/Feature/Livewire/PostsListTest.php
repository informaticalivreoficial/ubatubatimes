<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Posts\Posts;
use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PostsListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function makePost(array $attributes = []): Post
    {
        $category = CatPost::factory()->create();

        return Post::factory()->create(array_merge([
            'autor' => $this->user->id,
            'category' => $category->id,
            'content' => 'Conteúdo de teste',
            'status' => true,
            'publish_at' => null,
        ], $attributes));
    }

    public function test_filtra_por_busca_tipo_status_autor_e_categoria(): void
    {
        $categoryA = CatPost::factory()->create(['title' => 'Cidade']);
        $categoryB = CatPost::factory()->create(['title' => 'Esportes']);
        $otherUser = User::factory()->create();

        $this->makePost([
            'title' => 'Zeta Unico Noticia',
            'slug' => 'zeta-unico-noticia',
            'type' => 'noticia',
            'status' => true,
            'autor' => $this->user->id,
            'category' => $categoryA->id,
            'publish_at' => \Carbon\Carbon::parse('2026-12-14'),
        ]);

        $this->makePost([
            'title' => 'Omega Unico Artigo',
            'slug' => 'omega-unico-artigo',
            'type' => 'artigo',
            'status' => false,
            'autor' => $otherUser->id,
            'category' => $categoryB->id,
        ]);

        Livewire::test(Posts::class)
            ->set('search', 'Zeta Unico')
            ->assertSee('Zeta Unico Noticia')
            ->assertSee('14/12/2026')
            ->assertDontSee('Omega Unico Artigo')
            ->set('search', '')
            ->set('filterType', 'artigo')
            ->assertSee('Omega Unico Artigo')
            ->assertDontSee('Zeta Unico Noticia')
            ->set('filterType', '')
            ->set('filterStatus', 'draft')
            ->assertSee('Omega Unico Artigo')
            ->assertDontSee('Zeta Unico Noticia')
            ->set('filterStatus', '')
            ->set('filterAutor', (string) $otherUser->id)
            ->assertSee('Omega Unico Artigo')
            ->assertDontSee('Zeta Unico Noticia')
            ->set('filterAutor', '')
            ->set('filterCategory', (string) $categoryA->id)
            ->assertSee('Zeta Unico Noticia')
            ->assertDontSee('Omega Unico Artigo')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('filterType', '')
            ->assertSet('filterAutor', '')
            ->assertSet('filterStatus', '')
            ->assertSet('filterCategory', '')
            ->assertSee('Zeta Unico Noticia')
            ->assertSee('Omega Unico Artigo');
    }

    public function test_paginacao_infinita_carrega_mais_posts(): void
    {
        $category = CatPost::factory()->create();

        foreach (range(1, 22) as $i) {
            $this->makePost([
                'title' => sprintf('Post %02d', $i),
                'category' => $category->id,
            ]);
        }

        $component = Livewire::test(Posts::class);

        $component->assertViewHas('posts', function ($posts) {
            return $posts->count() === 20 && $posts->hasMorePages();
        });

        $component->call('loadMore')
            ->assertViewHas('posts', function ($posts) {
                return $posts->count() === 22 && !$posts->hasMorePages();
            });
    }

    public function test_alterna_status_do_post(): void
    {
        $post = $this->makePost(['status' => true]);

        Livewire::test(Posts::class)
            ->call('toggleStatus', $post->id);

        $this->assertFalse($post->fresh()->status);
    }
}
