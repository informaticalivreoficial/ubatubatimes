<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Companies\CompanyForm;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyFormPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_exibe_e_salva_plano_validade_e_dados_do_guia(): void
    {
        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();
        $destaque = CompanyPlan::where('slug', 'destaque')->firstOrFail();

        $company = Company::factory()->create([
            'category_id' => $pillar->id,
            'sub_category_id' => null,
            'zipcode' => '11680000',
            'cell_phone' => '12999990000',
            'email' => 'empresa@teste.com',
            'alias_name' => 'Empresa Teste',
        ]);

        Livewire::test(CompanyForm::class, ['company' => $company])
            ->assertSee('Plano e destaque no Guia')
            ->set('company_plan_id', $destaque->id)
            ->set('plan_expires_at', '2026-12-31')
            ->set('verified', '1')
            ->set('opening_hours', 'Seg a Sáb, 9h às 18h')
            ->set('video_url', 'https://youtu.be/abc123')
            ->call('save', 'published')
            ->assertHasNoErrors();

        $company->refresh();

        $this->assertSame($destaque->id, $company->company_plan_id);
        $this->assertSame('2026-12-31', $company->plan_expires_at->format('Y-m-d'));
        $this->assertSame('23:59:59', $company->plan_expires_at->format('H:i:s'));
        $this->assertTrue($company->verified);
        $this->assertSame('Seg a Sáb, 9h às 18h', $company->opening_hours);
        $this->assertSame('https://youtu.be/abc123', $company->video_url);
    }
}
