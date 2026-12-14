<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CompanyPlan;
use App\Services\EcosystemNotifier;
use Illuminate\Console\Command;

/**
 * Rebaixa para o plano gratuito as empresas com plano pago vencido e avisa a
 * empresa e a redação (banco, e-mail e Telegram).
 */
class ExpirarPlanosEmpresas extends Command
{
    protected $signature = 'companies:expirar-planos';

    protected $description = 'Expira planos pagos vencidos das empresas do Guia';

    public function handle(EcosystemNotifier $notifier): int
    {
        $free = CompanyPlan::where('period', 'free')
            ->orderBy('sort_order')
            ->first()
            ?? CompanyPlan::where('price', 0)->orderBy('sort_order')->first();

        $expired = Company::query()
            ->with('companyPlan')
            ->whereNotNull('plan_expires_at')
            ->where('plan_expires_at', '<', now())
            ->where(function ($query) use ($free) {
                $query->whereNull('company_plan_id');

                if ($free) {
                    $query->orWhere('company_plan_id', '!=', $free->id);
                }
            })
            ->get();

        foreach ($expired as $company) {
            $oldPlan = $company->companyPlan;

            $company->update([
                'company_plan_id' => $free?->id,
                'plan_expires_at' => null,
            ]);

            $notifier->planExpired($company, $oldPlan);
        }

        $this->info($expired->count() . ' plano(s) vencido(s) rebaixado(s) para o gratuito.');

        return self::SUCCESS;
    }
}
