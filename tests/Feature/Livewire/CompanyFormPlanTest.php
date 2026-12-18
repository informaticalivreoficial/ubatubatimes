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

    public function test_cadastra_nova_empresa_pelo_formulario(): void
    {
        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();

        Livewire::test(CompanyForm::class, ['company' => new Company()])
            ->assertSee('Cadastrar Empresa')
            ->set('alias_name', 'Empresa Nova')
            ->set('responsable_name', 'Responsável Nova')
            ->set('responsable_email', 'responsavel@teste.com')
            ->set('zipcode', '11680000')
            ->set('cell_phone', '(12) 99999-8888')
            ->set('email', 'nova@teste.com')
            ->set('category_id', $pillar->id)
            ->call('save', 'published')
            ->assertHasNoErrors();

        $company = Company::where('email', 'nova@teste.com')->firstOrFail();

        $this->assertSame('Empresa Nova', $company->alias_name);
        $this->assertTrue($company->status);
        $this->assertSame($pillar->id, $company->category_id);
    }
}
