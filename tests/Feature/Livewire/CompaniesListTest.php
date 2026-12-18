<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Companies\Companies;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompaniesListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function makeCompany(array $attributes = []): Company
    {
        $category = CatCompany::factory()->create();

        return Company::factory()->create(array_merge([
            'category_id' => $category->id,
            'sub_category_id' => null,
            'logo' => null,
            'status' => true,
        ], $attributes));
    }

    public function test_filtra_por_busca_status_categoria_e_plano(): void
    {
        $categoryA = CatCompany::factory()->create(['title' => 'Restaurantes']);
        $categoryB = CatCompany::factory()->create(['title' => 'Pousadas']);
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $this->makeCompany([
            'category_id' => $categoryA->id,
            'alias_name' => 'Alfa Unique',
            'status' => true,
            'company_plan_id' => $plan->id,
        ]);

        $this->makeCompany([
            'category_id' => $categoryB->id,
            'alias_name' => 'Beta Unique',
            'status' => false,
            'company_plan_id' => null,
        ]);

        Livewire::test(Companies::class)
            ->set('search', 'Alfa Unique')
            ->assertSee('Alfa Unique')
            ->assertDontSee('Beta Unique')
            ->set('search', '')
            ->set('status', 'inactive')
            ->assertSee('Beta Unique')
            ->assertDontSee('Alfa Unique')
            ->set('status', '')
            ->set('category', (string) $categoryA->id)
            ->assertSee('Alfa Unique')
            ->assertDontSee('Beta Unique')
            ->set('category', '')
            ->set('plan', (string) $plan->id)
            ->assertSee('Alfa Unique')
            ->assertDontSee('Beta Unique')
            ->set('plan', 'none')
            ->assertSee('Beta Unique')
            ->assertDontSee('Alfa Unique')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('status', '')
            ->assertSet('category', '')
            ->assertSet('plan', '')
            ->assertSee('Alfa Unique')
            ->assertSee('Beta Unique');
    }

    public function test_paginacao_infinita_carrega_mais_empresas(): void
    {
        foreach (range(1, 20) as $i) {
            $this->makeCompany([
                'alias_name' => sprintf('Empresa %02d', $i),
            ]);
        }

        $component = Livewire::test(Companies::class);

        $component->assertViewHas('companies', function ($companies) {
            return $companies->count() === 18 && $companies->hasMorePages();
        });

        $component->call('loadMore')
            ->assertViewHas('companies', function ($companies) {
                return $companies->count() === 20 && !$companies->hasMorePages();
            });
    }

    public function test_alterna_status_da_empresa(): void
    {
        $company = $this->makeCompany(['status' => true]);

        Livewire::test(Companies::class)
            ->call('toggleStatus', $company->id);

        $this->assertFalse($company->fresh()->status);
    }
}
