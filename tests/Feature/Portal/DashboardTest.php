<?php

namespace Tests\Feature\Portal;

use App\Livewire\Portal\CompanyProfile;
use App\Livewire\Portal\Notifications;
use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\Config;
use App\Models\Invoice;
use App\Notifications\EcosystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::create([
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
        return Company::factory()->create(array_merge([
            'alias_name' => 'Padaria da Praia',
            'email' => 'contato@padariadapraia.com',
            'responsable_email' => 'maria@padariadapraia.com',
            'status' => true,
        ], $attributes));
    }

    private function createInvoice(Company $company, array $attributes = []): Invoice
    {
        return Invoice::create(array_merge([
            'company_id' => $company->id,
            'amount' => 99.90,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'public_token' => Str::random(32),
        ], $attributes));
    }

    public function test_menu_exclusivo_e_exibido_somente_com_itens_da_area_do_anunciante(): void
    {
        $company = $this->createCompany();

        $this->actingAs($company, 'company')
            ->get(route('web.portal.dashboard'))
            ->assertOk()
            ->assertSee('Menu da área do anunciante')
            ->assertSee(route('web.portal.invoices'), false)
            ->assertSee(route('web.portal.company'), false)
            ->assertSee(route('web.portal.notifications'), false)
            ->assertSee(route('web.portal.logout'), false)
            ->assertSee('Área do anunciante')
            ->assertDontSee('Boletim das Ondas')
            ->assertDontSee('Previsão do Tempo');
    }

    public function test_dashboard_exibe_plano_faturas_e_notificacoes_apenas_da_empresa_autenticada(): void
    {
        $freePlan = CompanyPlan::where('slug', 'gratuito')->firstOrFail();
        $paidPlan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $company = $this->createCompany([
            'company_plan_id' => $paidPlan->id,
            'plan_expires_at' => now()->addDays(20),
        ]);
        $other = $this->createCompany([
            'alias_name' => 'Empresa Concorrente',
            'email' => 'contato@concorrente.com',
            'responsable_email' => 'joao@concorrente.com',
            'company_plan_id' => $freePlan->id,
        ]);

        $invoice = $this->createInvoice($company);
        $this->createInvoice($company, [
            'status' => 'paid',
            'paid_at' => now()->subDay(),
        ]);
        $otherInvoice = $this->createInvoice($other);

        $company->notify(new EcosystemNotification([
            'type' => 'payment_confirmed',
            'title' => 'Pagamento confirmado da Padaria',
            'message' => 'Seu pagamento foi identificado.',
        ]));
        $other->notify(new EcosystemNotification([
            'type' => 'payment_confirmed',
            'title' => 'Assunto exclusivo da concorrente',
            'message' => 'Não pode aparecer para outra empresa.',
        ]));

        $this->actingAs($company, 'company')
            ->get(route('web.portal.dashboard'))
            ->assertOk()
            ->assertSee('Padaria da Praia')
            ->assertSee('Destaque')
            ->assertSee('Publicada no Guia')
            ->assertSee('Faturas pendentes')
            ->assertSee('Pagamento confirmado da Padaria')
            ->assertDontSee('Empresa Concorrente')
            ->assertDontSee('Assunto exclusivo da concorrente');

        $this->actingAs($company, 'company')
            ->get(route('web.portal.invoices'))
            ->assertOk()
            ->assertSee('Pagar PIX')
            ->assertSee($invoice->paymentUrl(), false)
            ->assertDontSee($otherInvoice->paymentUrl(), false);
    }

    public function test_dashboard_mostra_plano_gratuito_quando_nao_ha_plano_pago_ativo(): void
    {
        $paidPlan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $company = $this->createCompany([
            'company_plan_id' => $paidPlan->id,
            'plan_expires_at' => now()->subDay(),
        ]);

        $this->actingAs($company, 'company')
            ->get(route('web.portal.dashboard'))
            ->assertOk()
            ->assertSee('Gratuito')
            ->assertSee('O plano Destaque venceu');
    }

    public function test_pagina_de_meus_dados_exibe_componente_e_dados_da_empresa(): void
    {
        $company = $this->createCompany([
            'alias_name' => 'Restaurante do Mar',
            'email' => 'contato@restaurantedomar.com',
            'phone' => '1234567890',
        ]);

        $this->actingAs($company, 'company')
            ->get(route('web.portal.company'))
            ->assertOk()
            ->assertSee('Restaurante do Mar')
            ->assertSee('contato@restaurantedomar.com')
            ->assertSeeLivewire(CompanyProfile::class);
    }

    public function test_empresa_atualiza_seus_dados_e_nao_afeta_outra_empresa(): void
    {
        $company = $this->createCompany([
            'alias_name' => 'Padaria da Praia',
            'email' => 'contato@padariadapraia.com',
        ]);
        $other = $this->createCompany([
            'alias_name' => 'Outra Empresa',
            'email' => 'contato@outraempresa.com',
            'responsable_name' => 'Responsável Original',
        ]);

        $this->actingAs($company, 'company');

        Livewire::test(CompanyProfile::class)
            ->set('responsable_name', 'Maria Souza')
            ->set('responsable_email', 'maria.souza@padariadapraia.com')
            ->set('email', 'novo@padariadapraia.com')
            ->set('whatsapp', '(12) 99999-8888')
            ->set('opening_hours', 'Todos os dias, das 8h às 20h')
            ->set('content', 'Nova descrição da padaria com mais de trinta caracteres para ficar válida.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true);

        $fresh = $company->fresh();
        $this->assertSame('Maria Souza', $fresh->responsable_name);
        $this->assertSame('maria.souza@padariadapraia.com', $fresh->responsable_email);
        $this->assertSame('novo@padariadapraia.com', $fresh->email);
        $this->assertSame('(12) 99999-8888', $fresh->whatsapp);
        $this->assertSame('Todos os dias, das 8h às 20h', $fresh->opening_hours);
        $this->assertStringContainsString('Nova descrição da padaria', $fresh->content);

        $this->assertSame('Responsável Original', $other->fresh()->responsable_name);
        $this->assertSame('contato@outraempresa.com', $other->fresh()->email);
    }

    public function test_atualizacao_de_dados_valida_email_unico_e_descricao_minima(): void
    {
        $company = $this->createCompany([
            'email' => 'contato@padariadapraia.com',
        ]);
        $other = $this->createCompany([
            'alias_name' => 'Outra Empresa',
            'email' => 'contato@outraempresa.com',
        ]);

        $this->actingAs($company, 'company');

        Livewire::test(CompanyProfile::class)
            ->set('email', 'contato@outraempresa.com')
            ->set('content', 'curta')
            ->call('save')
            ->assertHasErrors(['email', 'content'])
            ->assertSet('saved', false);

        $this->assertSame('contato@padariadapraia.com', $company->fresh()->email);
        $this->assertSame('contato@outraempresa.com', $other->fresh()->email);
    }

    public function test_descricao_da_empresa_e_escapada_ao_salvar(): void
    {
        $company = $this->createCompany();

        $this->actingAs($company, 'company');

        Livewire::test(CompanyProfile::class)
            ->set('content', '<script>alert(1)</script> Descrição segura com mais de trinta caracteres.')
            ->call('save')
            ->assertHasNoErrors();

        $stored = $company->fresh()->content;

        $this->assertStringNotContainsString('<script>', $stored);
        $this->assertStringContainsString('&lt;script&gt;', $stored);
    }

    public function test_notificacoes_lista_e_marca_como_lida_apenas_da_propria_empresa(): void
    {
        $company = $this->createCompany();
        $other = $this->createCompany([
            'alias_name' => 'Empresa Concorrente',
            'email' => 'contato@concorrente.com',
            'responsable_email' => 'joao@concorrente.com',
        ]);

        $company->notify(new EcosystemNotification([
            'type' => 'plan_renewal',
            'title' => 'Seu plano vence em breve',
            'message' => 'Renove para manter o destaque.',
        ]));
        $other->notify(new EcosystemNotification([
            'type' => 'plan_renewal',
            'title' => 'Aviso da concorrente',
            'message' => 'Mensagem privada da outra empresa.',
        ]));

        $ownNotification = $company->notifications()->firstOrFail();
        $otherNotification = $other->notifications()->firstOrFail();

        $this->actingAs($company, 'company');

        $component = Livewire::test(Notifications::class)
            ->assertSee('Seu plano vence em breve')
            ->assertDontSee('Aviso da concorrente');

        // Tentar marcar a notificação de outra empresa não deve alterá-la.
        $component->call('markAsRead', $otherNotification->id);

        $this->assertNull($otherNotification->fresh()->read_at);

        $component->call('markAsRead', $ownNotification->id);

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_marcar_todas_como_lidas_nao_atinge_outra_empresa(): void
    {
        $company = $this->createCompany();
        $other = $this->createCompany([
            'alias_name' => 'Empresa Concorrente',
            'email' => 'contato@concorrente.com',
            'responsable_email' => 'joao@concorrente.com',
        ]);

        $company->notify(new EcosystemNotification(['type' => 'plan_renewal', 'title' => 'Aviso 1', 'message' => 'Mensagem 1']));
        $company->notify(new EcosystemNotification(['type' => 'plan_renewal', 'title' => 'Aviso 2', 'message' => 'Mensagem 2']));
        $other->notify(new EcosystemNotification(['type' => 'plan_renewal', 'title' => 'Aviso 3', 'message' => 'Mensagem 3']));

        $this->actingAs($company, 'company');

        Livewire::test(Notifications::class)
            ->call('markAllAsRead');

        $this->assertSame(0, $company->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_area_da_empresa_nao_aceita_sessao_administrativa_web(): void
    {
        $company = $this->createCompany();

        $this->actingAs($company, 'company')
            ->get(route('web.portal.dashboard'))
            ->assertOk();

        $this->assertGuest('web');
    }
}
