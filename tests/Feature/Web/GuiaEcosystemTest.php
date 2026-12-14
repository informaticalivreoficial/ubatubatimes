<?php

namespace Tests\Feature\Web;

use App\Livewire\Web\RegistrarEmpresa;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\CompanyPlan;
use App\Models\Config;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuiaEcosystemTest extends TestCase
{
    use RefreshDatabase;

    private function createConfig(): Config
    {
        return Config::create([
            'app_name' => 'Ubatuba Times',
            'init_date' => 2008,
            'domain' => 'https://ubatubatimes.com.br',
            'email' => 'comercial@ubatubatimes.com.br',
            'whatsapp' => '(12) 99999-0000',
            'instagram' => 'https://instagram.com/ubatubatimes',
            'facebook' => 'https://facebook.com/ubatubatimesoficial',
            'youtube' => 'https://youtube.com/@ubatubatimes',
            'twitter' => 'https://x.com/ubatubatimes',
        ]);
    }

    private function createCompany(array $attributes = []): Company
    {
        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();
        $sub = CatCompany::where('slug', 'padarias-e-cafes')->firstOrFail();

        return Company::factory()->create(array_merge([
            'client' => false,
            'guia' => true,
            'highlight' => false,
            'status' => true,
            'category_id' => $pillar->id,
            'sub_category_id' => $sub->id,
            'alias_name' => 'Restaurante Teste',
            'city' => 'Ubatuba',
            'neighborhood' => 'Centro',
            'street' => 'Rua das Flores',
            'number' => '100',
            'complement' => null,
            'phone' => '1238421234',
            'cell_phone' => '12999990000',
            'whatsapp' => '12999990000',
            'email' => 'restaurante@teste.com',
            'company_plan_id' => Company::freePlan()?->id,
            'plan_expires_at' => null,
        ], $attributes));
    }

    public function test_hub_exibe_os_sete_pilares_e_chamadas_de_cadastro(): void
    {
        $this->createConfig();
        $this->createCompany();

        $response = $this->get('/guia-ubatuba');

        $response->assertOk();
        $response->assertSee('Onde comer');
        $response->assertSee('Onde se hospedar');
        $response->assertSee('Passeios e turismo');
        $response->assertSee('Imóveis para temporada');
        $response->assertSee('Comércio e serviços');
        $response->assertSee('Esportes e atividades náuticas');
        $response->assertSee('Profissionais e prestadores de serviços');
        $response->assertSee('Cadastrar empresa grátis');
        $response->assertSee('Restaurante Teste');
    }

    public function test_pagina_da_empresa_exibe_contato_localizacao_jsonld_e_badges(): void
    {
        $this->createConfig();
        $premium = CompanyPlan::where('slug', 'premium')->firstOrFail();

        $company = $this->createCompany([
            'alias_name' => 'Pousada Mar',
            'slug' => 'pousada-mar',
            'opening_hours' => 'Todos os dias, 8h às 22h',
            'company_plan_id' => $premium->id,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $response = $this->get('/guia-ubatuba/'.$company->slug);

        $response->assertOk();
        $response->assertSee('Pousada Mar');
        $response->assertSee('Premium');
        $response->assertSee('Verificado');
        $response->assertSee('Chamar no WhatsApp');
        $response->assertSee('Ligar');
        $response->assertSee('Ver rota');
        $response->assertSee('Rua das Flores 100, Centro, Ubatuba');
        $response->assertSee('Todos os dias, 8h às 22h');
        $response->assertSee('application/ld+json', false);
        $response->assertSee('LocalBusiness', false);
        $response->assertSee(route('web.guiaContato', ['slug' => $company->slug, 'type' => 'whatsapp']), false);
    }

    public function test_clique_de_contato_registra_lead_e_redireciona_para_whatsapp(): void
    {
        $this->createConfig();
        $company = $this->createCompany(['slug' => 'restaurante-teste']);

        $response = $this->get(route('web.guiaContato', [
            'slug' => $company->slug,
            'type' => 'whatsapp',
            'src' => 'hub',
        ]));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/5512999990000', $response->headers->get('Location'));

        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'type' => 'whatsapp',
            'source' => 'hub',
        ]);
    }

    public function test_tipo_de_contato_invalido_retorna_404(): void
    {
        $this->createConfig();
        $company = $this->createCompany();

        $this->get(route('web.guiaContato', ['slug' => $company->slug, 'type' => 'hack']))
            ->assertNotFound();
    }

    public function test_pagina_de_planos_exibe_planos_e_precos(): void
    {
        $this->createConfig();

        $response = $this->get('/guia-ubatuba/planos');

        $response->assertOk();
        $response->assertSee('Gratuito');
        $response->assertSee('Destaque');
        $response->assertSee('Premium');
        $response->assertSee('R$ 99/mês');
        $response->assertSee('R$ 249/mês');
        $response->assertSee('Cadastrar grátis');
    }

    public function test_busca_encontra_empresa_por_termo_e_categoria(): void
    {
        $this->createConfig();
        $this->createCompany(['alias_name' => 'Restaurante do Porto']);
        $this->createCompany([
            'alias_name' => 'Oficina Central',
            'category_id' => CatCompany::where('slug', 'profissionais-e-prestadores-de-servicos')->value('id'),
            'sub_category_id' => null,
            'email' => 'oficina@teste.com',
        ]);

        $this->get('/guia-ubatuba/buscar?q=porto')
            ->assertOk()
            ->assertSee('Restaurante do Porto')
            ->assertDontSee('Oficina Central');

        $this->get('/guia-ubatuba/buscar?categoria=profissionais-e-prestadores-de-servicos')
            ->assertOk()
            ->assertSee('Oficina Central')
            ->assertDontSee('Restaurante do Porto');
    }

    public function test_categoria_legada_redireciona_301_para_o_pilar(): void
    {
        $this->createConfig();

        $this->get('/guia-ubatuba/categoria/comercio')
            ->assertStatus(301)
            ->assertRedirect(route('web.guiaCategoria', 'comercio-e-servicos'));
    }

    public function test_plano_vencido_cai_para_o_gratuito_e_nao_da_destaque(): void
    {
        $this->createConfig();
        $premium = CompanyPlan::where('slug', 'premium')->firstOrFail();

        $company = $this->createCompany([
            'company_plan_id' => $premium->id,
            'plan_expires_at' => now()->subDay(),
        ]);

        $this->assertTrue($company->effectivePlan()->isFree());
        $this->assertFalse($company->isTopHome());
        $this->assertFalse($company->isVerified());
    }

    public function test_empresa_premium_aparece_no_topo_do_hub(): void
    {
        $this->createConfig();
        $premium = CompanyPlan::where('slug', 'premium')->firstOrFail();

        $this->createCompany([
            'alias_name' => 'Empresa Top',
            'company_plan_id' => $premium->id,
            'plan_expires_at' => now()->addMonth(),
        ]);

        $this->get('/guia-ubatuba')
            ->assertOk()
            ->assertSeeInOrder(['Empresas em evidência', 'Empresa Top']);
    }

    public function test_cadastro_publico_cria_empresa_pendente_no_plano_gratuito(): void
    {
        $this->createConfig();
        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();
        $sub = CatCompany::where('slug', 'padarias-e-cafes')->firstOrFail();

        Livewire::test(RegistrarEmpresa::class)
            ->set('alias_name', 'Padaria da Praia')
            ->set('responsable_name', 'João Silva')
            ->set('responsable_email', 'joao@exemplo.com')
            ->set('email', 'contato@padariadapraia.com')
            ->set('cell_phone', '(12) 99999-1111')
            ->set('whatsapp', '(12) 99999-1111')
            ->set('category_id', $pillar->id)
            ->set('sub_category_id', $sub->id)
            ->set('city', 'Ubatuba')
            ->set('neighborhood', 'Praia Grande')
            ->set('content', 'Padaria artesanal com pães, bolos e cafés da manhã todos os dias.')
            ->set('accept_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $company = Company::where('alias_name', 'Padaria da Praia')->firstOrFail();

        $this->assertFalse($company->status);
        $this->assertTrue($company->guia);
        $this->assertSame(Company::freePlan()->id, $company->company_plan_id);
        $this->assertSame($pillar->id, $company->category_id);
        $this->assertSame($sub->id, $company->sub_category_id);
    }

    public function test_cadastro_publico_valida_campos_obrigatorios_e_email_duplicado(): void
    {
        $this->createConfig();
        $this->createCompany(['email' => 'existente@teste.com']);

        Livewire::test(RegistrarEmpresa::class)
            ->set('alias_name', '')
            ->set('email', 'existente@teste.com')
            ->call('submit')
            ->assertHasErrors(['alias_name', 'responsable_name', 'cell_phone', 'category_id', 'content', 'accept_terms']);
    }

    public function test_lead_tambem_e_registrado_pelo_formulario_de_contato(): void
    {
        $this->createConfig();
        $company = $this->createCompany();

        \Illuminate\Support\Facades\Mail::fake();

        Livewire::test(\App\Livewire\Web\Email\ContactCompanyForm::class, ['empresa' => $company])
            ->set('nome', 'Maria')
            ->set('email', 'maria@exemplo.com')
            ->set('mensagem', 'Gostaria de fazer uma reserva para o fim de semana.')
            ->call('send')
            ->assertSet('success', true);

        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'type' => 'form',
        ]);
    }
}
