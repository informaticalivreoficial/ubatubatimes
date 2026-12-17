<?php

namespace Tests\Feature\Portal;

use App\Livewire\Portal\Login;
use App\Mail\Web\EcosystemMail;
use App\Models\Company;
use App\Models\Config;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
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
            'company_plan_id' => Company::freePlan()?->id,
            'status' => true,
        ], $attributes));
    }

    public function test_pagina_de_login_da_area_da_empresa_e_exibida(): void
    {
        $this->get(route('web.portal.login'))
            ->assertOk()
            ->assertSee('Área do anunciante')
            ->assertSee('Menu da área do anunciante')
            ->assertSeeLivewire(Login::class);
    }

    public function test_email_nao_cadastrado_exibe_mensagem_generica_e_nao_envia_email(): void
    {
        Mail::fake();

        Livewire::test(Login::class)
            ->set('email', 'ninguem@exemplo.com')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        Mail::assertNothingSent();
    }

    public function test_email_da_empresa_recebe_link_magico_com_token_valido(): void
    {
        Mail::fake();
        $company = $this->createCompany();

        Livewire::test(Login::class)
            ->set('email', 'CONTATO@PADARIADAPRAIA.COM')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $company->refresh();

        $this->assertNotNull($company->magic_token);
        $this->assertTrue($company->magic_token_expires_at->isFuture());

        Mail::assertSent(EcosystemMail::class, function (EcosystemMail $mail) use ($company) {
            return $mail->hasTo('contato@padariadapraia.com')
                && $mail->actionUrl === route('web.portal.login.confirm', ['token' => $company->magic_token]);
        });
    }

    public function test_email_do_responsavel_tambem_pode_solicitar_acesso(): void
    {
        Mail::fake();
        $company = $this->createCompany();

        Livewire::test(Login::class)
            ->set('email', 'maria@padariadapraia.com')
            ->call('submit')
            ->assertSet('sent', true);

        $this->assertNotNull($company->fresh()->magic_token);
        Mail::assertSent(EcosystemMail::class, fn (EcosystemMail $mail) => $mail->hasTo('maria@padariadapraia.com'));
    }

    public function test_tela_de_confirmacao_nao_consome_token_antes_do_clique(): void
    {
        $company = $this->createCompany();
        $token = $company->generateMagicToken();

        $this->get(route('web.portal.login.confirm', ['token' => $token]))
            ->assertOk()
            ->assertSee('Entrar como Padaria da Praia')
            ->assertSee(route('web.portal.login.authenticate', ['token' => $token]), false);

        $this->assertSame($token, $company->fresh()->magic_token);
    }

    public function test_confirmacao_autentica_empresa_no_guard_company_e_consome_token(): void
    {
        $company = $this->createCompany();
        $token = $company->generateMagicToken();

        $this->post(route('web.portal.login.authenticate', ['token' => $token]))
            ->assertRedirect(route('web.portal.dashboard'));

        $this->assertAuthenticatedAs($company, 'company');
        $this->assertGuest('web');

        $fresh = $company->fresh();
        $this->assertNull($fresh->magic_token);
        $this->assertNull($fresh->magic_token_expires_at);

        $this->get(route('web.portal.dashboard'))
            ->assertOk()
            ->assertSee('Padaria da Praia');
    }

    public function test_token_invalido_ou_expirado_nao_autentica(): void
    {
        $company = $this->createCompany();
        $token = $company->generateMagicToken();
        $company->update(['magic_token_expires_at' => now()->subMinute()]);

        $this->get(route('web.portal.login.confirm', ['token' => $token]))
            ->assertRedirect(route('web.portal.login'));

        $this->post(route('web.portal.login.authenticate', ['token' => $token]))
            ->assertRedirect(route('web.portal.login'));

        $this->assertGuest('company');

        $this->post(route('web.portal.login.authenticate', ['token' => 'token-que-nao-existe']))
            ->assertRedirect(route('web.portal.login'));

        $this->assertGuest('company');
    }

    public function test_token_nao_pode_ser_reutilizado(): void
    {
        $company = $this->createCompany();
        $token = $company->generateMagicToken();

        $this->post(route('web.portal.login.authenticate', ['token' => $token]))
            ->assertRedirect(route('web.portal.dashboard'));

        $this->post(route('web.portal.logout'));

        $this->post(route('web.portal.login.authenticate', ['token' => $token]))
            ->assertRedirect(route('web.portal.login'));

        $this->assertGuest('company');
    }

    public function test_area_da_empresa_exige_autenticacao(): void
    {
        $this->get(route('web.portal.dashboard'))
            ->assertRedirect(route('web.portal.login'));
    }

    public function test_logout_encerra_sessao_da_empresa(): void
    {
        $company = $this->createCompany();

        $this->actingAs($company, 'company')
            ->post(route('web.portal.logout'))
            ->assertRedirect(route('web.portal.login'));

        $this->assertGuest('company');
    }
}
