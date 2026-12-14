<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CompanyPlan;
use Illuminate\Console\Command;

/**
 * Rebaixa para o plano gratuito as empresas com plano pago vencido.
 * A página pública já ignora o plano vencido; este comando mantém o banco
 * limpo e o painel refletindo a realidade.
 */
class ExpirarPlanosEmpresas extends Command
{
    protected $signature = 'companies:expirar-planos';

    protected $description = 'Expira planos pagos vencidos das empresas do Guia';

    public function handle(): int
    {
        $free = CompanyPlan::where('period', 'free')
            ->orderBy('sort_order')
            ->first()
            ?? CompanyPlan::where('price', 0)->orderBy('sort_order')->first();

        $expired = Company::query()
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
            $company->update([
                'company_plan_id' => $free?->id,
                'plan_expires_at' => null,
            ]);
        }

        $this->info($expired->count() . ' plano(s) vencido(s) rebaixado(s) para o gratuito.');

        return self::SUCCESS;
    }
}
