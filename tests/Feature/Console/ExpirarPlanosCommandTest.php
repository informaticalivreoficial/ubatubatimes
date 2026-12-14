<?php

namespace Tests\Feature\Console;

use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyPlan;
use App\Mail\Web\EcosystemMail;
use App\Notifications\EcosystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExpirarPlanosCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_rebaixa_plano_vencido_para_o_gratuito(): void
    {
        $free = CompanyPlan::where('slug', 'gratuito')->firstOrFail();
        $premium = CompanyPlan::where('slug', 'premium')->firstOrFail();

        $pillar = CatCompany::where('slug', 'onde-comer')->firstOrFail();

        Mail::fake();
        Notification::fake();
        config(['telegram.enabled' => false, 'mail.contact_to' => 'admin@teste.com']);

        $expired = Company::factory()->create([
            'category_id' => $pillar->id,
            'sub_category_id' => null,
            'company_plan_id' => $premium->id,
            'plan_expires_at' => now()->subDay(),
            'status' => true,
            'email' => 'expirada@teste.com',
            'responsable_email' => 'exp@teste.com',
        ]);

        $active = Company::factory()->create([
            'category_id' => $pillar->id,
            'sub_category_id' => null,
            'company_plan_id' => $premium->id,
            'plan_expires_at' => now()->addDay(),
            'status' => true,
            'email' => 'active@teste.com',
        ]);

        $this->artisan('companies:expirar-planos')
            ->expectsOutputToContain('1 plano(s) vencido(s)')
            ->assertSuccessful();

        $this->assertSame($free->id, $expired->fresh()->company_plan_id);
        $this->assertNull($expired->fresh()->plan_expires_at);
        $this->assertSame($premium->id, $active->fresh()->company_plan_id);

        Notification::assertSentTo($expired, EcosystemNotification::class);
        Mail::assertSent(EcosystemMail::class, fn ($mail) => $mail->build()->hasTo('expirada@teste.com'));
    }
}
