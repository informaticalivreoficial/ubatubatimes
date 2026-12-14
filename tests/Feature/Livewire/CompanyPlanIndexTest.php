<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Companies\CompanyPlanIndex;
use App\Models\CompanyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyPlanIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_edita_preco_capacidades_e_beneficios_do_plano(): void
    {
        $plan = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $component = Livewire::test(CompanyPlanIndex::class);
        $rows = $component->get('rows');
        $index = collect($rows)->search(fn ($row) => $row['id'] === $plan->id);

        $this->assertNotFalse($index);

        $component
            ->set("rows.$index.price", '129.90')
            ->set("rows.$index.max_photos", 15)
            ->set("rows.$index.features_text", "Benefício A\nBenefício B")
            ->set("rows.$index.top_home", true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('swal:success');

        $plan->refresh();

        $this->assertSame('129.90', $plan->price);
        $this->assertSame(15, $plan->max_photos);
        $this->assertSame(['Benefício A', 'Benefício B'], $plan->features);
        $this->assertTrue($plan->top_home);
    }

    public function test_cria_novo_plano(): void
    {
        $before = CompanyPlan::count();

        Livewire::test(CompanyPlanIndex::class)
            ->call('createPlan')
            ->assertHasNoErrors();

        $this->assertSame($before + 1, CompanyPlan::count());
    }
}
