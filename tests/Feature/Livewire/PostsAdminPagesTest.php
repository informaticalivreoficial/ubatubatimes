<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Posts\CatPostForm;
use App\Livewire\Dashboard\Posts\CatPosts;
use App\Livewire\Dashboard\Posts\Crawlers;
use App\Livewire\Dashboard\Posts\Lixeira;
use App\Livewire\Dashboard\Posts\PostForm;
use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class PostsAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function makeCategory(array $attributes = []): CatPost
    {
        return CatPost::factory()->create(array_merge([
            'type' => 'noticia',
            'status' => true,
        ], $attributes));
    }

    private function makePost(array $attributes = []): Post
    {
        $category = $this->makeCategory();

        return Post::factory()->create(array_merge([
            'autor' => $this->user->id,
            'category' => $category->id,
            'content' => 'Conteúdo de teste',
            'status' => true,
            'publish_at' => null,
        ], $attributes));
    }

    public function test_listagem_de_categorias_filtra_e_ordena(): void
    {
        $this->makeCategory(['title' => 'Zeta Unica Cidade']);
        $this->makeCategory(['title' => 'Omega Unica Esportes']);

        Livewire::test(CatPosts::class)
            ->assertSee('Zeta Unica Cidade')
            ->assertSee('Omega Unica Esportes')
            ->set('search', 'Zeta Unica')
            ->assertSee('Zeta Unica Cidade')
            ->assertDontSee('Omega Unica Esportes')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSee('Omega Unica Esportes');
    }

    public function test_toggle_status_propaga_para_subcategorias(): void
    {
        $parent = $this->makeCategory(['title' => 'Cidade', 'status' => true]);
        $child = $this->makeCategory([
            'title' => 'Sub Cidade',
            'status' => true,
            'id_pai' => $parent->id,
        ]);

        Livewire::test(CatPosts::class)
            ->call('toggleStatus', $parent->id);

        $this->assertFalse($parent->fresh()->status);
        $this->assertFalse($child->fresh()->status);
    }

    public function test_modal_de_categoria_cadastra_e_atualiza(): void
    {
        $parent = $this->makeCategory(['title' => 'Cidade', 'type' => 'noticia']);

        Livewire::test(CatPostForm::class)
            ->dispatch('loadCategory', payload: ['categoryId' => $parent->id])
            ->assertSet('parentId', $parent->id)
            ->assertSet('type', 'noticia')
            ->set('title', 'Nova Subcategoria')
            ->call('save')
            ->assertDispatched('category-saved');

        $created = CatPost::where('title', 'Nova Subcategoria')->first();

        $this->assertNotNull($created);
        $this->assertSame($parent->id, $created->id_pai);
        $this->assertSame('noticia', $created->type);

        Livewire::test(CatPostForm::class)
            ->dispatch('loadCategory', payload: ['editId' => $created->id])
            ->assertSet('id', $created->id)
            ->assertSet('title', 'Nova Subcategoria')
            ->set('title', 'Subcategoria Editada')
            ->call('save');

        $this->assertSame('Subcategoria Editada', $created->fresh()->title);
    }

    public function test_lixeira_restaura_e_exclui_definitivamente(): void
    {
        $post = $this->makePost(['title' => 'Post Excluido']);
        $post->delete();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        Livewire::test(Lixeira::class)
            ->assertSee('Post Excluido')
            ->call('restore', $post->id);

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);

        $post->delete();

        Livewire::test(Lixeira::class)
            ->call('forceDeletePost', $post->id);

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_lixeira_filtra_por_busca_e_tipo(): void
    {
        $a = $this->makePost(['title' => 'Zeta Excluido', 'type' => 'noticia']);
        $b = $this->makePost(['title' => 'Omega Excluido', 'type' => 'artigo']);
        $a->delete();
        $b->delete();

        Livewire::test(Lixeira::class)
            ->set('search', 'Zeta Excluido')
            ->assertSee('Zeta Excluido')
            ->assertDontSee('Omega Excluido')
            ->call('clearFilters')
            ->set('filterType', 'artigo')
            ->assertSee('Omega Excluido')
            ->assertDontSee('Zeta Excluido');
    }

    public function test_crawlers_seleciona_todos_e_dispara_jobs(): void
    {
        Bus::fake();

        Livewire::test(Crawlers::class)
            ->call('selectAll')
            ->assertCount('selected', 7)
            ->call('sync')
            ->assertSet('syncing', false);

        Bus::assertDispatched(\App\Jobs\ImportUbatubaNoticias::class);
    }

    public function test_formulario_cadastra_post_publicado(): void
    {
        $parent = $this->makeCategory(['title' => 'Cidade', 'type' => 'noticia']);
        $child = $this->makeCategory([
            'title' => 'Sub Cidade',
            'type' => 'noticia',
            'id_pai' => $parent->id,
        ]);

        Livewire::test(PostForm::class, ['post' => new Post()])
            ->set('title', 'Nova Noticia de Teste')
            ->set('autor', $this->user->id)
            ->set('type', 'noticia')
            ->set('category', $child->id)
            ->set('content', 'Conteúdo completo da notícia de teste.')
            ->set('excerpt', 'Resumo')
            ->set('metaDescription', 'Meta descrição')
            ->set('thumb_caption', 'Legenda')
            ->set('comments', 0)
            ->call('save', 'published')
            ->assertHasNoErrors();

        $post = Post::where('title', 'Nova Noticia de Teste')->first();

        $this->assertNotNull($post);
        $this->assertTrue((bool) $post->status);
        $this->assertSame($child->id, $post->category);
    }
}
