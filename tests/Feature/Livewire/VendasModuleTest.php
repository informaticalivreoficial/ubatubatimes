<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Vendas\AdContractForm;
use App\Livewire\Dashboard\Vendas\AdContractIndex;
use App\Livewire\Dashboard\Vendas\AdForm;
use App\Livewire\Dashboard\Vendas\AdIndex;
use App\Livewire\Dashboard\Vendas\InvoiceIndex;
use App\Models\Ad;
use App\Models\AdContract;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\PagHiperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VendasModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function makeCompany(string $aliasName): Company
    {
        $category = CatCompany::factory()->create();

        return Company::factory()->create([
            'category_id' => $category->id,
            'sub_category_id' => null,
            'alias_name' => $aliasName,
            'logo' => null,
            'status' => true,
        ]);
    }

    private function makeContract(Company $company, Plan $plan, array $attributes = []): AdContract
    {
        return AdContract::create(array_merge([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'price' => 100,
            'free' => false,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'auto_renew' => true,
            'active' => true,
        ], $attributes));
    }

    public function test_lista_anuncios_com_busca_ordenacao_e_exclusao(): void
    {
        $plan = Plan::factory()->create(['name' => 'Banner Topo']);
        $companyA = $this->makeCompany('Alfa Mídia');
        $companyB = $this->makeCompany('Beta Outdoor');

        $adA = Ad::create([
            'company_id' => $companyA->id,
            'plan_id' => $plan->id,
            'title' => 'Anúncio Alfa',
            'image' => 'ads/alfa.jpg',
            'link' => 'https://alfa.test',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'active' => true,
        ]);

        $adB = Ad::create([
            'company_id' => $companyB->id,
            'plan_id' => $plan->id,
            'title' => 'Anúncio Beta',
            'image' => 'ads/beta.jpg',
            'link' => 'https://beta.test',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'active' => false,
        ]);

        $component = Livewire::test(AdIndex::class)
            ->assertSee('Alfa Mídia')
            ->assertSee('Beta Outdoor')
            ->set('search', 'Beta')
            ->assertSee('Beta Outdoor')
            ->assertDontSee('Alfa Mídia')
            ->set('search', '')
            ->call('sortBy', 'alias_name')
            ->assertSet('sortField', 'alias_name')
            ->assertSet('sortDirection', 'asc')
            ->call('sortBy', 'alias_name')
            ->assertSet('sortDirection', 'desc')
            ->call('delete', $adA->id)
            ->assertDispatched('swal:confirm');

        $component->call('deleteAd', $adA->id)
            ->assertDispatched('swal:success');

        $this->assertDatabaseMissing('ads', ['id' => $adA->id]);
        $this->assertDatabaseHas('ads', ['id' => $adB->id]);
    }

    public function test_contratos_filtram_por_situacao_e_geram_fatura(): void
    {
        $plan = Plan::factory()->create(['name' => 'Destaque']);

        $companyRunning = $this->makeCompany('Contrato Em Dia');
        $companyPending = $this->makeCompany('Contrato Pendente');
        $companyInactive = $this->makeCompany('Contrato Inativo');

        $running = $this->makeContract($companyRunning, $plan, ['price' => 120]);
        $pending = $this->makeContract($companyPending, $plan, ['price' => 80]);
        $inactive = $this->makeContract($companyInactive, $plan, [
            'active' => false,
            'free' => true,
            'price' => 0,
        ]);

        Invoice::create([
            'company_id' => $companyRunning->id,
            'ad_contract_id' => $running->id,
            'amount' => 120,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $component = Livewire::test(AdContractIndex::class)
            ->assertSee('Contrato Em Dia')
            ->assertSee('Contrato Pendente')
            ->assertSee('Contrato Inativo')
            ->assertViewHas('statusCounts', [
                'total' => 3,
                'running' => 1,
                'pending' => 1,
                'inactive' => 1,
            ])
            ->assertViewHas('activeRevenue', fn ($revenue): bool => (float) $revenue === 120.0);

        $component->call('setStatus', 'running')
            ->assertViewHas('contracts', fn ($contracts): bool => $contracts->count() === 1 && $contracts->first()->id === $running->id);

        $component->call('setStatus', 'pending')
            ->assertViewHas('contracts', fn ($contracts): bool => $contracts->count() === 1 && $contracts->first()->id === $pending->id);

        $component->call('setStatus', 'inactive')
            ->assertViewHas('contracts', fn ($contracts): bool => $contracts->count() === 1 && $contracts->first()->id === $inactive->id);

        $component->call('setStatus', '')
            ->assertViewHas('contracts', fn ($contracts): bool => $contracts->count() === 3);

        // Gera nova fatura para contrato pago não free
        $component->call('generateInvoice', $pending->id)
            ->assertDispatched('swal:success');

        $this->assertDatabaseHas('invoices', [
            'ad_contract_id' => $pending->id,
            'amount' => 80,
            'status' => 'pending',
        ]);

        // Contrato free não gera fatura
        $before = Invoice::where('ad_contract_id', $inactive->id)->count();

        $component->call('generateInvoice', $inactive->id)
            ->assertDispatched('swal:warning');

        $this->assertSame($before, Invoice::where('ad_contract_id', $inactive->id)->count());
    }

    public function test_cadastra_anuncio_com_upload_de_imagem(): void
    {
        Storage::fake();

        $company = $this->makeCompany('Empresa do Anúncio');
        $plan = Plan::factory()->create(['name' => 'Banner Lateral']);

        Livewire::test(AdForm::class)
            ->set('company_id', $company->id)
            ->set('plan_id', $plan->id)
            ->set('title', 'Anúncio de Verão')
            ->set('link', 'https://verao.test')
            ->set('start_date', now()->toDateString())
            ->set('end_date', now()->addDays(15)->toDateString())
            ->set('active', true)
            ->set('image', UploadedFile::fake()->image('banner.jpg', 300, 250))
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('swal:success')
            ->assertRedirect(route('vendas.ads.index'));

        $ad = Ad::where('title', 'Anúncio de Verão')->firstOrFail();

        $this->assertSame($company->id, $ad->company_id);
        $this->assertSame($plan->id, $ad->plan_id);
        $this->assertStringStartsWith("ads/{$ad->id}/", $ad->image);
        Storage::disk()->assertExists($ad->image);
    }

    public function test_cadastra_contrato_com_fatura_e_contrato_free(): void
    {
        $company = $this->makeCompany('Empresa Contratante');
        $plan = Plan::factory()->create(['name' => 'Banner Home']);

        Livewire::test(AdContractForm::class)
            ->set('company_id', $company->id)
            ->set('plan_id', $plan->id)
            ->set('price', '1.234,56')
            ->set('start_date', '01/01/2026')
            ->set('end_date', '31/12/2026')
            ->set('free', false)
            ->set('auto_renew', true)
            ->set('active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('swal:success')
            ->assertRedirect(route('vendas.contracts.index'));

        $contract = AdContract::where('company_id', $company->id)->firstOrFail();

        $this->assertEquals(1234.56, (float) $contract->price);
        $this->assertFalse($contract->free);
        $this->assertDatabaseHas('invoices', [
            'ad_contract_id' => $contract->id,
            'amount' => 1234.56,
            'status' => 'pending',
        ]);

        $invoicesBefore = Invoice::count();
        $companyFree = $this->makeCompany('Empresa Parceira');

        $freeComponent = Livewire::test(AdContractForm::class)
            ->set('company_id', $companyFree->id)
            ->set('plan_id', $plan->id)
            ->set('start_date', '01/02/2026');

        $freeComponent->set('free', true)
            ->assertSet('price', '0,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('vendas.contracts.index'));

        $freeContract = AdContract::where('company_id', $companyFree->id)->firstOrFail();

        $this->assertTrue($freeContract->free);
        $this->assertSame($invoicesBefore, Invoice::count());
    }

    public function test_faturas_resumem_valores_filtram_status_e_acoes(): void
    {
        $plan = Plan::factory()->create(['name' => 'Plano Faturas']);
        $company = $this->makeCompany('Empresa Faturas');
        $contract = $this->makeContract($company, $plan);

        $paid = Invoice::create([
            'company_id' => $company->id,
            'ad_contract_id' => $contract->id,
            'amount' => 100,
            'due_date' => now()->subDays(10)->toDateString(),
            'status' => 'paid',
            'paid_at' => now()->subDays(9),
        ]);

        $pending = Invoice::create([
            'company_id' => $company->id,
            'ad_contract_id' => $contract->id,
            'amount' => 50,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
        ]);

        $overdue = Invoice::create([
            'company_id' => $company->id,
            'ad_contract_id' => $contract->id,
            'amount' => 30,
            'due_date' => now()->subDays(4)->toDateString(),
            'status' => 'pending',
        ]);

        $canceled = Invoice::create([
            'company_id' => $company->id,
            'ad_contract_id' => $contract->id,
            'amount' => 20,
            'due_date' => now()->addDays(8)->toDateString(),
            'status' => 'canceled',
        ]);

        $component = Livewire::test(InvoiceIndex::class)
            ->assertSee('Em aberto')
            ->assertSee('Recebido')
            ->assertViewHas('summary', function (array $summary): bool {
                return $summary['total'] === 4
                    && $summary['open'] === 2
                    && $summary['overdue'] === 1
                    && (float) $summary['amount'] === 200.0
                    && (float) $summary['open_amount'] === 80.0
                    && (float) $summary['paid_amount'] === 100.0;
            })
            ->assertViewHas('statusCounts', [
                'total' => 4,
                'pending' => 1,
                'overdue' => 1,
                'paid' => 1,
                'canceled' => 1,
            ]);

        $component->call('setStatus', 'overdue')
            ->assertViewHas('invoices', fn ($invoices): bool => $invoices->count() === 1 && $invoices->first()->id === $overdue->id);

        $component->call('setStatus', 'invalido')
            ->assertSet('status', 'overdue');

        $component->call('setStatus', '')
            ->call('markAsPaid', $pending->id)
            ->assertDispatched('toast');

        $this->assertSame('paid', $pending->fresh()->status);
        $this->assertNotNull($pending->fresh()->paid_at);

        $component->call('cancel', $overdue->id)
            ->assertDispatched('toast');

        $this->assertSame('canceled', $overdue->fresh()->status);

        // Boleto já gerado bloqueia nova geração sem chamar o gateway
        $paid->update(['external_id' => 'ja-existe']);

        $component->call('generateBoleto', $paid->id)
            ->assertDispatched('toast');

        $this->assertSame('ja-existe', $paid->fresh()->external_id);

        // Geração de boleto com gateway simulado
        $this->mock(PagHiperService::class, function ($mock): void {
            $mock->shouldReceive('createBoleto')
                ->once()
                ->andReturn([
                    'transaction_id' => 'tx-123',
                    'boleto_url' => 'https://boleto.test/tx-123',
                ]);
        });

        $component->call('generateBoleto', $pending->id)
            ->assertDispatched('toast');

        $pending->refresh();
        $this->assertSame('tx-123', $pending->external_id);
        $this->assertSame('https://boleto.test/tx-123', $pending->boleto_url);
        $this->assertSame('boleto', $pending->payment_method);

        $this->assertNotNull($canceled);
    }
}
