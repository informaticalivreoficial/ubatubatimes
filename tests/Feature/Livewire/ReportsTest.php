<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Reports\Companies as ReportsCompanies;
use App\Livewire\Dashboard\Reports\Posts as ReportsPosts;
use App\Models\CatCompany;
use App\Models\CatPost;
use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\CompanyPlan;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $attributes = []): Post
    {
        $category = CatPost::factory()->create(['title' => 'Cidade', 'status' => 1]);
        $author = User::factory()->create(['name' => 'Redação']);

        $post = Post::factory()->create(array_merge([
            'autor' => $author->id,
            'category' => $category->id,
            'type' => 'noticia',
            'title' => 'Título de teste',
            'status' => true,
            'highlight' => false,
            'views' => 100,
            'publish_at' => null,
        ], $attributes));

        $post->forceFill(['created_at' => now()])->save();

        return $post;
    }

    private function makeCompany(array $attributes = []): Company
    {
        $category = CatCompany::factory()->create(['title' => 'Pousadas']);

        $company = Company::factory()->create(array_merge([
            'category_id' => $category->id,
            'sub_category_id' => null,
            'alias_name' => 'Empresa Teste',
            'status' => true,
            'guia' => false,
            'verified' => false,
            'highlight' => false,
            'views' => 100,
            'company_plan_id' => null,
            'plan_expires_at' => null,
        ], $attributes));

        $company->forceFill(['created_at' => now()])->save();

        return $company;
    }

    private function actingAsAdminWithTwoFactor(): User
    {
        $user = User::factory()->create(['status' => 1]);

        $this->actingAs($user)->withSession([
            'auth.two_factor_user_id' => $user->id,
            'auth.two_factor_at' => now()->getTimestamp(),
        ]);

        return $user;
    }

    public function test_relatorio_de_posts_calcula_indicadores_e_filtra(): void
    {
        $this->makePost(['title' => 'Notícia publicada', 'type' => 'noticia', 'status' => true, 'views' => 120, 'highlight' => true]);
        $this->makePost(['title' => 'Artigo rascunho', 'type' => 'artigo', 'status' => false, 'views' => 30]);

        $component = Livewire::test(ReportsPosts::class);

        $report = $component->get('report');

        $this->assertSame(2, $report['summary']['total_posts']);
        $this->assertSame(1, $report['summary']['published']);
        $this->assertSame(1, $report['summary']['drafts']);
        $this->assertSame(150, $report['summary']['views']);
        $this->assertSame(1, $report['summary']['highlighted']);
        $this->assertSame(1, $report['types']['noticia']);
        $this->assertSame(1, $report['types']['artigo']);
        $this->assertSame('Notícia publicada', $report['top_posts'][0]['title']);

        $component
            ->assertSee('Relatório de Posts')
            ->assertSee('Exportar PDF')
            ->assertSee(e(route('reports.posts.pdf', ['period' => '30', 'type' => 'all', 'status' => 'all'])), false);

        $component->set('type', 'noticia');
        $this->assertSame(1, $component->get('report')['summary']['total_posts']);

        $component->set('type', 'all')->set('status', 'draft');
        $this->assertSame(1, $component->get('report')['summary']['total_posts']);
        $this->assertSame(0, $component->get('report')['summary']['published']);

        $component->set('period', '180');
        $this->assertNotEmpty($component->get('labels'));

        $component
            ->call('clearFilters')
            ->assertSet('period', '30')
            ->assertSet('type', 'all')
            ->assertSet('status', 'all')
            ->assertDispatched('updateChart');
    }

    public function test_relatorio_de_empresas_calcula_indicadores_e_filtra(): void
    {
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $active = $this->makeCompany([
            'alias_name' => 'Pousada Destaque',
            'status' => true,
            'guia' => true,
            'verified' => true,
            'views' => 250,
            'company_plan_id' => $plan->id,
        ]);

        $this->makeCompany([
            'alias_name' => 'Empresa Inativa',
            'status' => false,
            'views' => 50,
            'company_plan_id' => null,
        ]);

        CompanyLead::create(['company_id' => $active->id, 'type' => 'whatsapp', 'source' => 'empresa']);
        CompanyLead::create(['company_id' => $active->id, 'type' => 'phone', 'source' => 'empresa']);

        $component = Livewire::test(ReportsCompanies::class);
        $report = $component->get('report');

        $this->assertSame(2, $report['summary']['total']);
        $this->assertSame(1, $report['summary']['active']);
        $this->assertSame(1, $report['summary']['inactive']);
        $this->assertSame(1, $report['summary']['verified']);
        $this->assertSame(1, $report['summary']['in_guide']);
        $this->assertSame(300, $report['summary']['views']);
        $this->assertSame(1, $report['summary']['paid_plan_active']);
        $this->assertSame(2, $report['leads']['total']);
        $this->assertSame(0.0, (float) $report['revenue']['total']);
        $this->assertSame('Pousada Destaque', $report['top_companies'][0]['name']);

        $component
            ->assertSee('Relatório de Empresas')
            ->assertSee('Exportar PDF')
            ->assertSee(e(route('reports.companies.pdf', ['period' => '30', 'status' => 'all', 'plan' => 'all'])), false);

        $component->set('status', 'inactive');
        $this->assertSame(1, $component->get('report')['summary']['total']);
        $this->assertSame('Empresa Inativa', $component->get('report')['top_companies'][0]['name']);

        $component->set('status', 'all')->set('plan', (string) $plan->id);
        $this->assertSame(1, $component->get('report')['summary']['total']);
        $this->assertSame('Pousada Destaque', $component->get('report')['top_companies'][0]['name']);

        $component->set('plan', 'none');
        $this->assertSame(1, $component->get('report')['summary']['total']);
        $this->assertSame('Empresa Inativa', $component->get('report')['top_companies'][0]['name']);

        $component->set('period', '180');
        $this->assertNotEmpty($component->get('labels'));

        $component
            ->call('clearFilters')
            ->assertSet('period', '30')
            ->assertSet('status', 'all')
            ->assertSet('plan', 'all')
            ->assertDispatched('updateChart');
    }

    public function test_exporta_relatorio_de_posts_em_pdf(): void
    {
        $this->makePost();

        $this->actingAsAdminWithTwoFactor();
        $response = $this->get(route('reports.posts.pdf', ['period' => 30]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_exporta_relatorio_de_empresas_em_pdf(): void
    {
        $this->makeCompany();

        $this->actingAsAdminWithTwoFactor();
        $response = $this->get(route('reports.companies.pdf', ['period' => 30]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_visitante_nao_exporta_relatorios(): void
    {
        $this->get(route('reports.posts.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.companies.pdf'))->assertRedirect(route('login'));
    }
}
