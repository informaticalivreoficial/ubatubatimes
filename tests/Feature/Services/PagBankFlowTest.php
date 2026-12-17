<?php

namespace Tests\Feature\Services;

use App\Livewire\Web\ContratarPlano;
use App\Livewire\Web\RegistrarEmpresa;
use App\Mail\Web\EcosystemMail;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\CompanyPlan;
use App\Models\Config;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\EcosystemNotification;
use App\Services\PlanPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PagBankFlowTest extends TestCase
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

    private function createAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $user = User::factory()->create(['status' => 1]);
        $user->assignRole('super-admin');

        return $user;
    }

    private function createCompany(array $attributes = []): Company
    {
        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();

        return Company::factory()->create(array_merge([
            'client' => false,
            'guia' => true,
            'highlight' => false,
            'status' => true,
            'category_id' => $pillar->id,
            'sub_category_id' => null,
            'alias_name' => 'Empresa PagTest',
            'email' => 'empresa@popteste.com',
            'responsable_email' => 'responsavel@popteste.com',
            'responsable_name' => 'João Silva',
            'responsable_cpf' => '12345678909',
            'document_company' => '12345678000199',
            'cell_phone' => '12999990000',
            'whatsapp' => '12999990000',
            'company_plan_id' => Company::freePlan()?->id,
            'plan_expires_at' => null,
            ...$attributes,
        ]));
    }

    private function enableTelegram(): void
    {
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:token-de-teste',
            'telegram.chat_id' => '-1001234567890',
        ]);
    }

    private function orderResponse(string $invoiceRef, string $status = 'WAITING', string $paidAt = '2026-12-14T16:30:00-03:00'): array
    {
        $charge = [
            'id' => 'CHAR_TESTE_' . $invoiceRef,
            'reference_id' => $invoiceRef,
            'status' => $status,
            'description' => 'Plano Destaque do Guia de Ubatuba',
            'amount' => ['value' => 9900, 'currency' => 'BRL', 'summary' => ['total' => 9900, 'paid' => $status === 'PAID' ? 9900 : 0]],
            'payment_method' => ['type' => 'PIX', 'pix' => ['expiration_date' => '2026-12-17T18:00:00Z']],
            'qr_code' => [
                'id' => 'QRCO_TESTE',
                'text' => '00020101021226850014br.gov.bcb.pix2563api-h.pagseguro.com/pix/v2/TESTE',
            ],
        ];

        if ($status === 'PAID') {
            $charge['paid_at'] = $paidAt;
        }

        return [
            'id' => 'ORDE_TESTE_' . $invoiceRef,
            'reference_id' => $invoiceRef,
            'charges' => [$charge],
        ];
    }

    public function test_checkout_cria_fatura_pendente_pix_e_notifica_admin_empresa_e_telegram(): void
    {
        Mail::fake();
        Notification::fake();
        $this->enableTelegram();
        $admin = $this->createAdmin();

        config(['mail.contact_to' => 'admin@teste.com']);

        $company = $this->createCompany([
            'responsable_cpf' => null,
            'document_company' => null,
        ]);
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
            'services.pagbank.webhook_url' => null,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders' => function ($request) {
                $ref = $request->data()['reference_id'];

                return Http::response($this->orderResponse($ref), 201);
            },
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $invoice = app(PlanPaymentService::class)->createCheckout($company, $plan, [
            'name' => 'João Silva',
            'email' => 'empresa@popteste.com',
            'tax_id' => '123.456.789-09',
            'phone' => '(12) 99999-0000',
        ]);

        $this->assertSame('pending', $invoice->status);
        $this->assertSame($plan->id, $invoice->company_plan_id);
        $this->assertSame('99.00', $invoice->amount);
        $this->assertSame('00020101021226850014br.gov.bcb.pix2563api-h.pagseguro.com/pix/v2/TESTE', $invoice->pix_code);
        $this->assertNotEmpty($invoice->public_token);
        $this->assertSame('ORDE_TESTE_' . 'ubatubatimes-invoice-' . $invoice->id, $invoice->pagbank_order_id);
        $this->assertSame('12345678909', $company->fresh()->responsable_cpf);

        Http::assertSent(function ($request) use ($invoice) {
            if (! str_contains($request->url(), 'sandbox.api.pagseguro.com/orders')) {
                return false;
            }

            $data = $request->data();

            return $request->hasHeader('Authorization', 'Bearer token-de-teste')
                && $data['reference_id'] === 'ubatubatimes-invoice-' . $invoice->id
                && $data['charges'][0]['reference_id'] === 'ubatubatimes-invoice-' . $invoice->id
                && $data['customer']['tax_id'] === '12345678909'
                && $data['customer']['phones'][0]['area'] === '12'
                && $data['items'][0]['unit_amount'] === 9900
                && $data['charges'][0]['payment_method']['type'] === 'PIX'
                && in_array(route('webhook.pagbank'), $data['notification_urls'], true);
        });

        Notification::assertSentTo($admin, EcosystemNotification::class);
        Notification::assertSentTo($company, EcosystemNotification::class);

        Mail::assertSent(EcosystemMail::class, function (EcosystemMail $mail) {
            return $mail->build()->hasTo('admin@teste.com');
        });
        Mail::assertSent(EcosystemMail::class, function (EcosystemMail $mail) {
            return $mail->build()->hasTo('empresa@popteste.com');
        });

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.telegram.org/bot123456:token-de-teste/sendMessage'));
    }

    public function test_webhook_central_no_n8n_e_usado_como_url_de_notificacao(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);

        $company = $this->createCompany();
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();
        $centralUrl = 'https://n8n.informaticalivre.com.br/webhook/pagbank-teste-central';

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
            'services.pagbank.webhook_url' => $centralUrl,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders' => function ($request) {
                $ref = $request->data()['reference_id'];

                return Http::response($this->orderResponse($ref), 201);
            },
        ]);

        app(PlanPaymentService::class)->createCheckout($company, $plan, [
            'name' => 'João Silva',
            'email' => 'empresa@popteste.com',
            'tax_id' => '123.456.789-09',
            'phone' => '(12) 99999-0000',
        ]);

        Http::assertSent(function ($request) use ($centralUrl) {
            if (! str_contains($request->url(), 'sandbox.api.pagseguro.com/orders')) {
                return false;
            }

            $data = $request->data();

            return ($data['notification_urls'] ?? []) === [$centralUrl];
        });
    }

    public function test_webhook_aceita_referencia_prefixada_pelo_n8n(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);

        $company = $this->createCompany(['status' => false, 'guia' => true]);
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $plan->id,
            'plan_period' => 'monthly',
            'amount' => $plan->price,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-prefixado',
            'pagbank_order_id' => 'ORDE_PREFIXADO',
            'expires_at' => now()->addDays(3),
        ]);

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => false,
        ]);

        $reference = 'ubatubatimes-invoice-' . $invoice->id;
        $payload = $this->orderResponse($reference, 'PAID', '2026-12-14T16:30:00-03:00');
        $payload['id'] = 'ORDE_PREFIXADO';
        $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->call('POST', '/api/webhook/pagbank', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_AUTHENTICITY_TOKEN' => hash('sha256', 'token-de-teste-' . $raw),
        ], $raw)->assertOk();

        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_checkout_publico_pelo_livewire_redireciona_para_pagina_de_pagamento(): void
    {
        Mail::fake();
        Notification::fake();
        $this->createConfig();
        $this->createAdmin();
        $company = $this->createCompany();
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
            'services.pagbank.webhook_url' => null,
            'telegram.enabled' => false,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders' => function ($request) {
                $ref = $request->data()['reference_id'];

                return Http::response($this->orderResponse($ref), 201);
            },
        ]);

        $component = Livewire::test(ContratarPlano::class, ['planSlug' => 'destaque'])
            ->set('company_email', $company->email)
            ->set('customer_name', 'João Silva')
            ->set('tax_id', '12345678909')
            ->set('phone', '(12) 99999-0000')
            ->call('submit')
            ->assertHasNoErrors();

        $invoice = Invoice::query()->latest('id')->firstOrFail();

        $component->assertRedirect(route('web.guiaPagamento', ['token' => $invoice->public_token]));

        $this->assertSame('pending', $invoice->status);
        $this->assertSame($plan->id, $invoice->company_plan_id);
    }

    public function test_erro_de_chave_pix_ausente_traduz_mensagem_e_cancela_fatura(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);

        $company = $this->createCompany();
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
            'services.pagbank.webhook_url' => null,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders' => Http::response([
                'error_messages' => [[
                    'code' => '40010',
                    'error' => 'PIX_KEY_NOT_FOUND',
                    'description' => 'Pix key was not found for pix payment method',
                    'parameter_name' => 'charges[0].payment_method.type',
                ]],
            ], 400),
        ]);

        try {
            app(PlanPaymentService::class)->createCheckout($company, $plan, [
                'name' => 'João Silva',
                'email' => 'empresa@popteste.com',
                'tax_id' => '12345678909',
                'phone' => '(12) 99999-0000',
            ]);

            $this->fail('A cobrança PIX deveria ter falhado.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('chave PIX ativa', $exception->getMessage());
            $this->assertStringNotContainsString('Pix key was not found', $exception->getMessage());
        }

        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $this->assertSame('canceled', $invoice->status);
        $this->assertNull($invoice->pagbank_order_id);
    }

    public function test_erro_de_credencial_invalida_orienta_sobre_token_e_ambiente(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);

        $company = $this->createCompany();
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => false,
            'services.pagbank.webhook_url' => null,
        ]);

        Http::fake([
            'https://api.pagseguro.com/orders' => Http::response([
                'error_messages' => [[
                    'code' => 'UNAUTHORIZED',
                    'description' => 'Invalid credential. Review AUTHORIZATION header',
                ]],
            ], 401),
        ]);

        try {
            app(PlanPaymentService::class)->createCheckout($company, $plan, [
                'name' => 'João Silva',
                'email' => 'empresa@popteste.com',
                'tax_id' => '12345678909',
                'phone' => '(12) 99999-0000',
            ]);

            $this->fail('A cobrança PIX deveria ter falhado.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('credenciais da integração', $exception->getMessage());
            $this->assertStringContainsString('sandbox/produção', $exception->getMessage());
        }
    }

    public function test_webhook_pagbank_confirma_pagamento_ativa_plano_e_e_idempotente(): void
    {
        Mail::fake();
        Notification::fake();
        $this->enableTelegram();
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);
        $admin = $this->createAdmin();
        config(['mail.contact_to' => 'admin@teste.com']);

        $company = $this->createCompany(['status' => false, 'guia' => true]);
        $premium = CompanyPlan::where('slug', 'premium')->firstOrFail();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $premium->id,
            'plan_period' => 'monthly',
            'amount' => $premium->price,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-teste-123',
            'pagbank_order_id' => 'ORDE_WEBHOOK',
            'expires_at' => now()->addDays(3),
        ]);

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => false,
        ]);

        $payload = $this->orderResponse('invoice-' . $invoice->id, 'PAID', '2026-12-14T16:30:00-03:00');
        $payload['id'] = 'ORDE_WEBHOOK';
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash('sha256', 'token-de-teste-' . $raw);

        // Assinatura inválida é descartada
        $this->call('POST', '/api/webhook/pagbank', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_AUTHENTICITY_TOKEN' => 'assinatura-errada',
        ], $raw)->assertStatus(401);

        $this->assertSame('pending', $invoice->fresh()->status);

        $this->call('POST', '/api/webhook/pagbank', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_AUTHENTICITY_TOKEN' => $signature,
        ], $raw)->assertOk();

        $invoice->refresh();
        $company->refresh();

        $this->assertTrue($invoice->isPaid());
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame($premium->id, $company->company_plan_id);
        $this->assertTrue($company->status);
        $this->assertTrue($company->plan_expires_at->isFuture());
        $firstExpiry = $company->plan_expires_at->toDateTimeString();

        // Reenvio do webhook não estende o plano de novo
        $this->call('POST', '/api/webhook/pagbank', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_AUTHENTICITY_TOKEN' => $signature,
        ], $raw)->assertOk();

        $this->assertSame($firstExpiry, $company->fresh()->plan_expires_at->toDateTimeString());

        Notification::assertSentTo($admin, EcosystemNotification::class);
        Notification::assertSentTo($company, EcosystemNotification::class);
        Mail::assertSent(EcosystemMail::class, fn ($mail) => $mail->build()->hasTo('empresa@popteste.com'));
    }

    public function test_webhook_no_formato_cobranca_avulsa_tambem_ativa_plano(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);
        $this->createAdmin();

        $company = $this->createCompany();
        $destaque = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $destaque->id,
            'plan_period' => 'monthly',
            'amount' => 99,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-cobranca',
            'pagbank_charge_id' => 'CHAR_AVULSA',
            'expires_at' => now()->addDays(3),
        ]);

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => false,
        ]);

        $payload = [
            'id' => 'CHAR_AVULSA',
            'reference_id' => 'invoice-' . $invoice->id,
            'status' => 'PAID',
            'paid_at' => '2026-12-14T16:35:00-03:00',
        ];

        $raw = json_encode($payload);
        $signature = hash('sha256', 'token-de-teste-' . $raw);

        $this->call('POST', '/api/webhook/pagbank', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_AUTHENTICITY_TOKEN' => $signature,
        ], $raw)->assertOk();

        $this->assertTrue($invoice->fresh()->isPaid());
        $this->assertSame($destaque->id, $company->fresh()->company_plan_id);
    }

    public function test_conciliacao_confirma_pedido_pago_e_expira_pix_vencido(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);
        $this->createAdmin();
        $this->createConfig();

        $company = $this->createCompany();
        $destaque = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $paid = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $destaque->id,
            'plan_period' => 'monthly',
            'amount' => 99,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-conciliar',
            'pagbank_order_id' => 'ORDE_PAGO',
            'expires_at' => now()->addDays(3),
        ]);

        $expired = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $destaque->id,
            'plan_period' => 'monthly',
            'amount' => 99,
            'due_date' => now()->subDay()->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-expirado',
            'pagbank_order_id' => 'ORDE_VENCIDO',
            'expires_at' => now()->subHour(),
        ]);

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders/ORDE_PAGO' => Http::response(
                $this->orderResponse('invoice-' . $paid->id, 'PAID'),
                200
            ),
            'https://sandbox.api.pagseguro.com/orders/ORDE_VENCIDO' => Http::response(
                $this->orderResponse('invoice-' . $expired->id, 'WAITING'),
                200
            ),
        ]);

        $this->artisan('pagbank:conciliar')->assertSuccessful();

        $this->assertTrue($paid->fresh()->isPaid());
        $this->assertSame($destaque->id, $company->fresh()->company_plan_id);
        $this->assertSame('overdue', $expired->fresh()->status);

        Mail::assertSent(EcosystemMail::class, function (EcosystemMail $mail) {
            return $mail->build()->hasTo('empresa@popteste.com')
                && str_contains($mail->mailSubject, 'PIX');
        });
    }

    public function test_renovacao_automatica_gera_pix_para_plano_vencendo_sem_duplicar(): void
    {
        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false]);
        $this->createAdmin();
        $this->createConfig();

        $destaque = CompanyPlan::where('slug', 'destaque')->firstOrFail();
        $company = $this->createCompany([
            'company_plan_id' => $destaque->id,
            'plan_expires_at' => now()->addDays(3),
            'status' => true,
        ]);

        config([
            'services.pagbank.token' => 'token-de-teste',
            'services.pagbank.sandbox' => true,
            'services.pagbank.webhook_url' => null,
        ]);

        Http::fake([
            'https://sandbox.api.pagseguro.com/orders' => function ($request) {
                $ref = $request->data()['reference_id'];

                return Http::response($this->orderResponse($ref), 201);
            },
        ]);

        $this->artisan('companies:renovar-planos')->assertSuccessful();
        $this->artisan('companies:renovar-planos')->assertSuccessful();

        $invoices = Invoice::where('company_id', $company->id)->where('company_plan_id', $destaque->id)->get();

        $this->assertCount(1, $invoices);
        $this->assertTrue($invoices->first()->is_renewal);
        $this->assertSame('pending', $invoices->first()->status);
        $this->assertNotEmpty($invoices->first()->pix_code);

        Mail::assertSent(EcosystemMail::class, function (EcosystemMail $mail) {
            return $mail->build()->hasTo('empresa@popteste.com')
                && str_contains($mail->mailSubject, 'perto de vencer');
        });
    }

    public function test_pagina_e_status_do_pagamento_pix(): void
    {
        $this->createConfig();

        $company = $this->createCompany();
        $destaque = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $destaque->id,
            'plan_period' => 'monthly',
            'amount' => 99,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => 'token-publico',
            'pix_code' => '00020101021226850014br.gov.bcb.pix2563api-h.pagseguro.com/pix/v2/TESTE',
            'expires_at' => now()->addDays(3),
        ]);

        $this->get(route('web.guiaPagamento', ['token' => $invoice->public_token]))
            ->assertOk()
            ->assertSee('Pagamento via PIX')
            ->assertSee('PIX copia e cola')
            ->assertSee('Empresa PagTest')
            ->assertSee('<svg', false);

        $this->getJson(route('web.guiaPagamentoStatus', ['token' => $invoice->public_token]))
            ->assertOk()
            ->assertJson(['status' => 'pending', 'paid' => false]);

        $invoice->update(['status' => 'paid', 'paid_at' => now()]);

        $this->getJson(route('web.guiaPagamentoStatus', ['token' => $invoice->public_token]))
            ->assertOk()
            ->assertJson(['status' => 'paid', 'paid' => true]);
    }

    public function test_cadastro_publico_notifica_admin_empresa_por_email_bd_e_telegram(): void
    {
        Mail::fake();
        Notification::fake();
        $this->enableTelegram();
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);
        $this->createConfig();
        $admin = $this->createAdmin();
        config(['mail.contact_to' => 'admin@teste.com']);

        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();

        Livewire::test(RegistrarEmpresa::class)
            ->set('alias_name', 'Café Notificado')
            ->set('responsable_name', 'Maria Souza')
            ->set('responsable_email', 'maria@notificado.com')
            ->set('email', 'contato@cafenotificado.com')
            ->set('cell_phone', '(12) 99999-2222')
            ->set('category_id', $pillar->id)
            ->set('city', 'Ubatuba')
            ->set('content', 'Cafeteria com cafés especiais e bolos artesanais no centro de Ubatuba.')
            ->set('accept_terms', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $company = Company::where('alias_name', 'Café Notificado')->firstOrFail();

        Notification::assertSentTo($admin, EcosystemNotification::class);
        Notification::assertSentTo($company, EcosystemNotification::class);

        Mail::assertSent(EcosystemMail::class, fn ($mail) => $mail->build()->hasTo('admin@teste.com'));
        Mail::assertSent(EcosystemMail::class, fn ($mail) => $mail->build()->hasTo('maria@notificado.com'));

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.telegram.org/bot123456:token-de-teste/sendMessage'));

        // Ainda grava as notificações no banco (notificações do admin e da empresa)
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_email_ecosystem_renderiza_markdown(): void
    {
        $html = (new EcosystemMail('Assunto de teste', 'Título de teste', ['Primeira linha'], 'Ação', 'https://example.com'))->render();

        $this->assertStringContainsString('Título de teste', $html);
        $this->assertStringContainsString('Primeira linha', $html);
        $this->assertStringContainsString('https://example.com', $html);
    }

    public function test_notificacoes_sao_persistidas_no_banco(): void
    {
        Mail::fake();
        $this->createConfig();
        $admin = $this->createAdmin();
        config(['mail.contact_to' => 'admin@teste.com', 'telegram.enabled' => false]);

        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();

        Livewire::test(RegistrarEmpresa::class)
            ->set('alias_name', 'Empresa BD')
            ->set('responsable_name', 'Pedro Lima')
            ->set('responsable_email', 'pedro@empresabd.com')
            ->set('email', 'contato@empresabd.com')
            ->set('cell_phone', '(12) 99999-3333')
            ->set('category_id', $pillar->id)
            ->set('city', 'Ubatuba')
            ->set('content', 'Empresa de teste para validar as notificações gravadas no banco de dados.')
            ->set('accept_terms', true)
            ->call('submit')
            ->assertHasNoErrors();

        $company = Company::where('alias_name', 'Empresa BD')->firstOrFail();

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => Company::class,
            'notifiable_id' => $company->id,
        ]);
    }
}
