<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Vendas\PlanIndex;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_salva_preco_descricao_e_destaque_do_formato(): void
    {
        $plan = Plan::factory()->create([
            'name' => 'Banner Topo',
            'slug' => 'home_top',
            'price' => null,
            'description' => null,
            'highlight' => false,
            'active' => true,
        ]);

        Livewire::test(PlanIndex::class)
            ->assertSee('Banner Topo')
            ->set('rows.0.description', 'Primeira dobra da home')
            ->set('rows.0.price', '1200')
            ->set('rows.0.highlight', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('swal:success');

        $plan->refresh();

        $this->assertSame('Primeira dobra da home', $plan->description);
        $this->assertSame('1200.00', $plan->price);
        $this->assertTrue($plan->highlight);
    }
}
