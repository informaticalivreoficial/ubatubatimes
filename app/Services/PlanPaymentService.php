<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Ciclo de vida das faturas de planos do Guia:
 * criação da cobrança PIX no PagBank, ativação automática do plano quando o
 * pagamento é confirmado (webhook ou conciliação) e renovação automática.
 */
class PlanPaymentService
{
    public function __construct(
        private PagBankService $pagbank,
        private EcosystemNotifier $notifier
    ) {
    }

    /**
     * Cria a fatura pendente + cobrança PIX no PagBank + notificações.
     *
     * @param  array{name: string, email?: ?string, tax_id: string, phone?: ?string}  $customer
     */
    public function createCheckout(Company $company, CompanyPlan $plan, array $customer, bool $renewal = false): Invoice
    {
        if ($plan->isFree() || ! $plan->active) {
            throw new InvalidArgumentException('Este plano não está disponível para contratação.');
        }

        if (! $this->pagbank->configured()) {
            throw new RuntimeException('O pagamento online via PIX está indisponível no momento. Fale com o nosso comercial.');
        }

        // Guarda o CPF/CNPJ informado no checkout (se ainda não houver) para
        // que a renovação automática consiga gerar as próximas cobranças.
        $taxDigits = preg_replace('/\D/', '', (string) ($customer['tax_id'] ?? ''));

        if ($taxDigits !== '') {
            $updates = [];

            if (strlen($taxDigits) === 11 && empty($company->getRawOriginal('responsable_cpf'))) {
                $updates['responsable_cpf'] = $taxDigits;
            }

            if (strlen($taxDigits) === 14 && empty($company->getRawOriginal('document_company'))) {
                $updates['document_company'] = $taxDigits;
            }

            if ($updates !== []) {
                $company->update($updates);
                $company->refresh();
            }
        }

        // Renovação: o PIX vale até um dia depois do vencimento do plano para
        // não gerar cobranças duplicadas todos os dias enquanto não é pago.
        $expiresAt = $renewal && $company->plan_expires_at && $company->plan_expires_at->isFuture()
            ? $company->plan_expires_at->copy()->addDays(1)
            : now()->addDays(3);

        $invoice = Invoice::create([
            'company_id' => $company->id,
            'company_plan_id' => $plan->id,
            'plan_period' => $plan->period,
            'amount' => $plan->price,
            'due_date' => $expiresAt->toDateString(),
            'status' => 'pending',
            'payment_method' => 'pix',
            'public_token' => Str::random(48),
            'expires_at' => $expiresAt,
            'is_renewal' => $renewal,
        ]);

        try {
            $charge = $this->pagbank->createPixCharge($invoice, $company, $plan, $customer, $expiresAt);

            $invoice->update([
                'pagbank_order_id' => $charge['order_id'],
                'pagbank_charge_id' => $charge['charge_id'],
                'pix_code' => $charge['pix_code'],
                'expires_at' => $charge['expires_at'],
            ]);
        } catch (Throwable $exception) {
            $invoice->update(['status' => 'canceled']);

            Log::error('PlanPayment: falha ao gerar cobrança PIX', [
                'invoice' => $invoice->id,
                'company' => $company->id,
                'erro' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $invoice->load(['company', 'companyPlan']);

        $this->notifier->planContracted($invoice, $renewal);

        return $invoice;
    }

    /**
     * Confirma o pagamento (idempotente) e ativa/estende o plano da empresa.
     * Retorna true quando a fatura foi efetivamente marcada como paga agora.
     *
     * @param  array<string, mixed>|null  $payload  payload do PagBank (opcional)
     */
    public function confirmPayment(Invoice $invoice, ?array $payload = null): bool
    {
        $paidAt = $payload ? $this->pagbank->extractPaidAt($payload) : null;

        $activated = DB::transaction(function () use ($invoice, $paidAt) {
            $fresh = Invoice::with(['company', 'companyPlan'])
                ->lockForUpdate()
                ->find($invoice->id);

            if (! $fresh || $fresh->isPaid()) {
                return null;
            }

            $fresh->update([
                'status' => 'paid',
                'paid_at' => $paidAt ?: now(),
            ]);

            $company = $fresh->company;
            $plan = $fresh->companyPlan;

            if ($company && $plan && ! $plan->isFree()) {
                $samePlanActive = $company->company_plan_id === $plan->id
                    && $company->plan_expires_at
                    && $company->plan_expires_at->isFuture();

                $base = $samePlanActive
                    ? $company->plan_expires_at->copy()
                    : now();

                $period = $fresh->plan_period ?: $plan->period;
                $newExpiry = $period === 'yearly'
                    ? $base->copy()->addYearNoOverflow()
                    : $base->copy()->addMonthNoOverflow();

                $company->update([
                    'company_plan_id' => $plan->id,
                    'plan_expires_at' => $newExpiry,
                    'status' => true,
                    'guia' => true,
                ]);
            }

            return $fresh->load(['company', 'companyPlan']);
        });

        if (! $activated) {
            return false;
        }

        $this->notifier->paymentConfirmed($activated);

        return true;
    }

    /**
     * Marca uma fatura pendente como cancelada/expirada sem notificar.
     */
    public function closePending(Invoice $invoice, string $status = 'canceled'): void
    {
        if ($invoice->status !== 'pending') {
            return;
        }

        $invoice->update(['status' => $status]);
    }

    /**
     * Marca a fatura PIX como expirada e avisa a empresa.
     */
    public function expirePending(Invoice $invoice): void
    {
        if ($invoice->status !== 'pending') {
            return;
        }

        $invoice->update(['status' => 'overdue']);

        $invoice->load(['company', 'companyPlan']);
        $this->notifier->pixExpired($invoice);
    }
}
