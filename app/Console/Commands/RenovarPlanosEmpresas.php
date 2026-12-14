<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Invoice;
use App\Services\PagBankService;
use App\Services\PlanPaymentService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gera automaticamente a cobrança PIX de renovação para empresas com plano
 * pago vencendo nos próximos 5 dias (uma única fatura pendente por plano) e
 * notifica a empresa com o link de pagamento.
 */
class RenovarPlanosEmpresas extends Command
{
    protected $signature = 'companies:renovar-planos';

    protected $description = 'Gera cobranças PIX automáticas de renovação para planos de empresas perto de vencer';

    public function handle(
        PlanPaymentService $payments,
        PagBankService $pagbank,
        TelegramService $telegram
    ): int {
        if (! $pagbank->configured()) {
            $this->info('PagBank não configurado; renovação automática ignorada.');

            return self::SUCCESS;
        }

        $companies = Company::query()
            ->with('companyPlan')
            ->whereNotNull('company_plan_id')
            ->whereNotNull('plan_expires_at')
            ->where('plan_expires_at', '>', now())
            ->where('plan_expires_at', '<=', now()->addDays(5))
            ->available()
            ->get();

        $created = 0;

        foreach ($companies as $company) {
            $plan = $company->effectivePlan();

            if (! $plan || $plan->isFree()) {
                continue;
            }

            $hasPending = Invoice::query()
                ->where('company_id', $company->id)
                ->where('company_plan_id', $plan->id)
                ->where('status', 'pending')
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($hasPending) {
                continue;
            }

            $taxId = $company->digits('document_company') ?: $company->digits('responsable_cpf');

            if (! in_array(strlen($taxId), [11, 14], true)) {
                Log::warning('RenovarPlanos: empresa sem CPF/CNPJ válido para renovação', [
                    'company' => $company->id,
                ]);

                try {
                    $telegram->notify('⚠️ Renovação não gerada', [
                        'Empresa' => $company->alias_name,
                        'Plano' => $plan->name,
                        'Motivo' => 'CPF/CNPJ ausente ou inválido no cadastro da empresa',
                    ]);
                } catch (Throwable) {
                    // ignore
                }

                continue;
            }

            try {
                $payments->createCheckout($company, $plan, [
                    'name' => $company->responsable_name ?: $company->alias_name,
                    'email' => $company->email,
                    'tax_id' => $taxId,
                    'phone' => $company->whatsappNumber(),
                ], true);

                $created++;
            } catch (Throwable $exception) {
                Log::error('RenovarPlanos: falha ao gerar renovação', [
                    'company' => $company->id,
                    'erro' => $exception->getMessage(),
                ]);

                try {
                    $telegram->notify('⚠️ Falha ao gerar renovação de plano', [
                        'Empresa' => $company->alias_name,
                        'Plano' => $plan->name,
                        'Erro' => $exception->getMessage(),
                    ]);
                } catch (Throwable) {
                    // ignore
                }
            }
        }

        $this->info($created . ' renovação(ões) gerada(s).');

        return self::SUCCESS;
    }
}
